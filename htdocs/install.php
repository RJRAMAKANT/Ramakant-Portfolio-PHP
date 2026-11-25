<?php
// One-time installer. Open https://yourdomain.com/install.php once, then DELETE this file.
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require __DIR__ . '/inc/init.php';
$lock = __DIR__ . '/storage/installed.lock';
$msg = ''; $done = false; $err = [];
$schema = [
 "CREATE TABLE IF NOT EXISTS settings (k VARCHAR(64) NOT NULL PRIMARY KEY, v MEDIUMTEXT) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
 "CREATE TABLE IF NOT EXISTS projects (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(160) NOT NULL, icon VARCHAR(20) NOT NULL DEFAULT 'heart', cats VARCHAR(120) NOT NULL DEFAULT 'web', short_desc VARCHAR(300) NOT NULL, long_desc TEXT, tags VARCHAR(300) NOT NULL DEFAULT '', sort_order INT NOT NULL DEFAULT 0, is_visible TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
 "CREATE TABLE IF NOT EXISTS education (id INT AUTO_INCREMENT PRIMARY KEY, icon VARCHAR(10) NOT NULL DEFAULT 'cap', period VARCHAR(60) NOT NULL DEFAULT '', title VARCHAR(160) NOT NULL, institute VARCHAR(160) NOT NULL DEFAULT '', description VARCHAR(400) NOT NULL DEFAULT '', sort_order INT NOT NULL DEFAULT 0, is_visible TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
 "CREATE TABLE IF NOT EXISTS experience (id INT AUTO_INCREMENT PRIMARY KEY, period VARCHAR(60) NOT NULL DEFAULT '', title VARCHAR(160) NOT NULL, description VARCHAR(600) NOT NULL DEFAULT '', sort_order INT NOT NULL DEFAULT 0, is_visible TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
 "CREATE TABLE IF NOT EXISTS messages (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(160) NOT NULL, topic VARCHAR(60) NOT NULL DEFAULT '', message TEXT NOT NULL, ip VARCHAR(45) NOT NULL DEFAULT '', user_agent VARCHAR(255) NOT NULL DEFAULT '', is_read TINYINT(1) NOT NULL DEFAULT 0, emailed TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY idx_ip (ip, created_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
 "CREATE TABLE IF NOT EXISTS admins (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(60) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
 "CREATE TABLE IF NOT EXISTS login_attempts (id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, attempted_at INT NOT NULL, KEY idx_ip (ip, attempted_at)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];
$locked = file_exists($lock);
$cfgOk = $CFG['db_name'] !== '' && $CFG['db_user'] !== '';
if (!$locked && $cfgOk && $_SERVER['REQUEST_METHOD'] === 'POST') {
  $u = trim($_POST['username'] ?? ''); $p = $_POST['password'] ?? ''; $p2 = $_POST['password2'] ?? ''; $em = trim($_POST['email'] ?? '');
  if (!preg_match('/^[A-Za-z0-9_.-]{3,40}$/', $u)) $err[] = 'Username must be 3-40 letters, numbers or . _ -';
  if (strlen($p) < 8) $err[] = 'Password must be at least 8 characters.';
  if ($p !== $p2) $err[] = 'Passwords do not match.';
  if (!filter_var($em, FILTER_VALIDATE_EMAIL)) $err[] = 'Enter a valid email: contact messages are sent here.';
  if (!$err) {
    try {
      $pdo = db();
      foreach ($schema as $q) $pdo->exec($q);
      $D = defaults();
      if (!(int)$pdo->query('SELECT COUNT(*) FROM projects')->fetchColumn()) {
        $s = $pdo->prepare('INSERT INTO projects (title, icon, cats, short_desc, long_desc, tags, sort_order) VALUES (?,?,?,?,?,?,?)');
        foreach ($D['projects'] as $i => $r) $s->execute([$r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $i + 1]);
        $s = $pdo->prepare('INSERT INTO education (icon, period, title, institute, description, sort_order) VALUES (?,?,?,?,?,?)');
        foreach ($D['education'] as $i => $r) $s->execute([$r[0], $r[1], $r[2], $r[3], $r[4], $i + 1]);
        $s = $pdo->prepare('INSERT INTO experience (period, title, description, sort_order) VALUES (?,?,?,?)');
        foreach ($D['experience'] as $i => $r) $s->execute([$r[0], $r[1], $r[2], $i + 1]);
        $s = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
        foreach ($D['settings'] as $k => $v) $s->execute([$k, $v]);
      }
      $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)')->execute(['notify_email', $em]);
      $pdo->prepare('INSERT INTO admins (username, password_hash) VALUES (?, ?)')->execute([$u, password_hash($p, PASSWORD_DEFAULT)]);
      file_put_contents($lock, date('c'));
      $done = true;
    } catch (Throwable $ex) { $err[] = 'Database error: ' . $ex->getMessage(); }
  }
}
?><!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Install</title>
<style>body{margin:0;min-height:100vh;display:grid;place-items:center;background:#050a17;color:#eaf1ff;font:16px/1.6 system-ui,sans-serif;padding:20px}.c{max-width:460px;width:100%;background:#0e1a36;border:1px solid #243256;border-radius:20px;padding:30px}h1{margin:0 0 6px;font-size:1.5rem}p{color:#93a4c8}label{display:block;margin:14px 0 6px;font-size:.9rem}input{width:100%;padding:12px 14px;border-radius:12px;border:1px solid #2a3a63;background:#0a1328;color:#eaf1ff;font:inherit;box-sizing:border-box}button{margin-top:20px;width:100%;padding:13px;border:0;border-radius:12px;background:linear-gradient(120deg,#2dd4bf,#8b7bff);color:#04101a;font-weight:700;font-size:1rem;cursor:pointer}.e{background:#3a1520;border:1px solid #7a2a3c;border-radius:10px;padding:10px 14px;margin:10px 0;color:#ffb3c0}.ok{background:#0f3a33;border:1px solid #1d7a69;border-radius:10px;padding:10px 14px;color:#9ff0df}a{color:#2dd4bf}code{background:#0a1328;padding:2px 6px;border-radius:6px}</style></head><body><div class="c">
<h1>Portfolio installer</h1>
<?php if ($done): ?>
  <div class="ok">Installed successfully. Your current portfolio content is now in the database.</div>
  <p><b>Important:</b> delete <code>install.php</code> from your server now.</p>
  <p><a href="admin/login.php">Go to admin login →</a> &nbsp; <a href="index.php">View site →</a></p>
<?php elseif ($locked): ?>
  <div class="ok">Already installed.</div><p>For safety, delete <code>install.php</code> from your server.</p><p><a href="admin/login.php">Admin login →</a></p>
<?php elseif (!$cfgOk): ?>
  <div class="e">Database details are missing.</div><p>Open <code>config.php</code>, fill <code>db_host</code>, <code>db_name</code>, <code>db_user</code>, <code>db_pass</code> (from your hosting panel → MySQL Databases), upload it again and refresh this page.</p>
<?php else: ?>
  <p>Create your admin account. The tables will be created and filled with your current portfolio content.</p>
  <?php foreach ($err as $x) echo '<div class="e">' . e($x) . '</div>'; ?>
  <form method="post" autocomplete="off">
    <label>Admin username</label><input name="username" required value="<?= e($_POST['username'] ?? '') ?>">
    <label>Admin email (contact messages are sent here)</label><input name="email" type="email" required value="<?= e($_POST['email'] ?? '') ?>">
    <label>Password (min 8 characters)</label><input name="password" type="password" required>
    <label>Repeat password</label><input name="password2" type="password" required>
    <button>Install now</button>
  </form>
<?php endif; ?>
</div></body></html>
