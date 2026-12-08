<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_login();
$u = user();
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_profile'])) {
    $name = trim((string)($_POST['name'] ?? ''));
    $location = trim((string)($_POST['location'] ?? ''));
    if ($name === '' || mb_strlen($name) > 100) {
        $error = 'Enter a name with no more than 100 characters.';
    } elseif (mb_strlen($location) > 120) {
        $error = 'Location must be 120 characters or fewer.';
    } else {
        try {
            sb_update_profile($name, $location, $pdo);
            $u = user();
            $success = 'Your profile details have been updated.';
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $password = (string)($_POST['new_password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');
    if (strlen($password) < 8) {
        $error = 'Your new password must contain at least 8 characters.';
    } elseif ($password !== $confirm) {
        $error = 'The new passwords do not match.';
    } else {
        try {
            sb_update_password($password);
            $success = 'Your password has been changed.';
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }
    }
}

$active = 'settings';
$title = 'Settings';
require 'includes/header.php';
?>
<div class="settings-page">
  <h1>Settings</h1>
  <p class="muted">Manage your TraPic account information and password.</p>
  <?php if ($error !== ''): ?><div class="err" role="alert"><?= e($error) ?></div><?php endif; ?>
  <?php if ($success !== ''): ?><div class="ok" role="status"><?= e($success) ?></div><?php endif; ?>
  <section class="card settings-card">
    <h2>Profile Information</h2>
    <form method="post">
      <label for="name">Full Name</label>
      <input id="name" type="text" name="name" maxlength="100" value="<?= e($u['name']) ?>" required>
      <label for="email">Email Address</label>
      <input id="email" type="email" value="<?= e($u['email']) ?>" disabled>
      <small class="muted">Your email address is managed by Supabase Authentication.</small>
      <label for="location">Location</label>
      <input id="location" type="text" name="location" maxlength="120" value="<?= e($u['location'] ?? '') ?>" placeholder="City or area">
      <button class="btn" type="submit" name="save_profile" value="1">Save Profile</button>
    </form>
  </section>
  <section class="card settings-card">
    <h2>Change Password</h2>
    <form method="post">
      <label for="new_password">New Password</label>
      <input id="new_password" type="password" name="new_password" minlength="8" autocomplete="new-password" required>
      <label for="confirm_password">Confirm New Password</label>
      <input id="confirm_password" type="password" name="confirm_password" minlength="8" autocomplete="new-password" required>
      <button class="btn" type="submit" name="change_password" value="1">Update Password</button>
    </form>
  </section>
</div>
<?php require 'includes/footer.php'; ?>
