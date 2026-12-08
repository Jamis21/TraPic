<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (user()) {
    header('Location: ' . ((user()['role'] ?? 'user') === 'admin' ? 'admin.php' : 'dashboard.php'));
    exit;
}
$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'Enter a valid email address and your password.';
    } else {
        try {
            $auth = sb_auth_login($email, $password);
            $profile = sb_set_session($auth, $pdo);
            header('Location: ' . (($profile['role'] ?? 'user') === 'admin' ? 'admin.php' : 'dashboard.php'));
            exit;
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Login | TraPic</title><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"></head>
<body><div class="authbg">
<div class="nav"><a href="index.php">TraPic</a><div class="links"><a href="index.php">Home</a><a href="index.php#features">Features</a><a class="btn" href="register.php">Register</a></div></div>
<div class="authcard"><h1>Welcome Back</h1><p class="sub">Sign in to continue to TraPic.</p>
<?php if ($error !== ''): ?><div class="err" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="login.php" autocomplete="on">
<label for="email">Email Address</label><input id="email" type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
<label for="password">Password</label><input id="password" type="password" name="password" autocomplete="current-password" required>
<button class="btn" type="submit">Sign In</button>
</form><p class="sub" style="margin-top:20px">Don't have an account? <a href="register.php">Create one</a></p>
</div></div></body></html>
