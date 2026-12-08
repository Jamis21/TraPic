<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (user()) {
    header('Location: ' . ((user()['role'] ?? 'user') === 'admin' ? 'admin.php' : 'dashboard.php'));
    exit;
}
$error = '';
$success = '';
$name = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string)($_POST['name'] ?? ''));
    $email = strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm'] ?? '');

    if ($name === '' || mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter your name (up to 100 characters) and a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Use a password with at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'Passwords do not match.';
    } else {
        try {
            $result = sb_auth_signup($email, $password, $name);
            if (!empty($result['access_token'])) {
                $profile = sb_set_session($result, $pdo);
                header('Location: ' . (($profile['role'] ?? 'user') === 'admin' ? 'admin.php' : 'dashboard.php'));
                exit;
            }
            $success = 'Registration request sent. Check your email and click the confirmation link. After confirming, return here and sign in.';
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}
?><!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Register | TraPic</title><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet"><link rel="stylesheet" href="assets/css/style.css"></head>
<body><div class="authbg">
<div class="nav"><a href="index.php">TraPic</a><div class="links"><a href="index.php">Home</a><a href="index.php#features">Features</a><a class="btn white" href="login.php">Login</a></div></div>
<div class="authcard"><h1>Create Account</h1><p class="sub">Join the TraPic road-safety community.</p>
<?php if ($error !== ''): ?><div class="err" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($success !== ''): ?><div class="ok" role="status"><?= e($success) ?></div><?php endif; ?>
<form method="post" action="register.php" autocomplete="on">
<label for="name">Full Name</label><input id="name" type="text" name="name" value="<?= e($name) ?>" maxlength="100" autocomplete="name" required>
<label for="email">Email Address</label><input id="email" type="email" name="email" value="<?= e($email) ?>" autocomplete="email" required>
<label for="password">Password</label><input id="password" type="password" name="password" minlength="8" autocomplete="new-password" required>
<label for="confirm">Confirm Password</label><input id="confirm" type="password" name="confirm" minlength="8" autocomplete="new-password" required>
<button class="btn" type="submit">Create Account</button>
</form><p class="sub" style="margin-top:20px">Already registered? <a href="login.php">Sign in</a></p>
</div></div></body></html>
