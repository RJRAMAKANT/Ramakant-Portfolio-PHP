<?php
require __DIR__ . '/inc/layout.php'; require_admin();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check(); $pdo = db();
  $s = $pdo->prepare('SELECT * FROM admins WHERE id = ?'); $s->execute([$_SESSION['admin']['id']]); $u = $s->fetch();
  $new = $_POST['new'] ?? '';
  if (!$u || !password_verify($_POST['current'] ?? '', $u['password_hash'])) $err = 'Current password is wrong.';
  elseif (strlen($new) < 8) $err = 'New password must be at least 8 characters.';
  elseif ($new !== ($_POST['new2'] ?? '')) $err = 'New passwords do not match.';
  else { $pdo->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $u['id']]); session_regenerate_id(true); flash('Password changed.'); go('password.php'); }
}
admin_head('Password', 'password');
?>
<h1>Change password</h1><p class="sub">Use a strong password you don’t use anywhere else.</p>
<?php if ($err) echo '<div class="fl err">' . e($err) . '</div>'; ?>
<div class="card" style="max-width:480px"><form method="post"><?= csrf_field() ?>
<label>Current password</label><input type="password" name="current" required autocomplete="current-password">
<label>New password</label><input type="password" name="new" required minlength="8" autocomplete="new-password">
<label>Repeat new password</label><input type="password" name="new2" required autocomplete="new-password">
<p><button>Update password</button></p></form></div>
<?php admin_foot();
