<?php
require __DIR__ . '/inc/layout.php';
if (!empty($_SESSION['admin'])) go('index.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check();
  try {
    $pdo = db(); $ip = client_ip();
    $pdo->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([time() - 3600]);
    $c = $pdo->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at > ?'); $c->execute([$ip, time() - 900]);
    if ((int)$c->fetchColumn() >= 5) $err = 'Too many failed attempts. Please wait 15 minutes and try again.';
    else {
      $s = $pdo->prepare('SELECT * FROM admins WHERE username = ?'); $s->execute([trim($_POST['username'] ?? '')]); $u = $s->fetch();
      if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['admin'] = ['id' => (int)$u['id'], 'user' => $u['username']];
        $pdo->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
        go('index.php');
      }
      $pdo->prepare('INSERT INTO login_attempts (ip, attempted_at) VALUES (?, ?)')->execute([$ip, time()]);
      $err = 'Wrong username or password.';
    }
  } catch (Throwable $e) { $err = 'Database is not ready. Run install.php first and check config.php.'; }
}
admin_head('Login', '', false);
?>

<style>
  /* Full screen centering layout */
  body, html { height: 100%; margin: 0; background: var(--bg, #0a0a0f); }
  
  /* Subtle background glow */
  body::before {
    content: '';
    position: fixed;
    top: -20%; left: -10%;
    width: 50vw; height: 50vw;
    background: radial-gradient(circle, rgba(127,127,127,0.1) 0%, transparent 60%);
    z-index: 0;
    pointer-events: none;
  }

  .login-container {
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 100vh;
    width: 100%;
    position: relative;
    z-index: 1;
    padding: 20px;
    box-sizing: border-box;
  }

  .login-card {
    width: 100%;
    max-width: 420px;
    background: rgba(var(--card-bg-rgb, 18, 18, 26), 0.6);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 20px;
    padding: 40px;
    box-shadow: 0 24px 64px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.05);
  }

  .login-header {
    text-align: center;
    margin-bottom: 32px;
  }

  .login-logo {
    width: 56px;
    height: 56px;
    background: linear-gradient(135deg, var(--v), var(--a));
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    font-weight: 800;
    color: #fff;
    margin: 0 auto 16px auto;
    box-shadow: 0 8px 24px rgba(127,127,127,0.3);
  }

  .login-header h1 {
    margin: 0;
    font-size: 24px;
    font-weight: 700;
    color: #fff;
    letter-spacing: -0.5px;
  }

  .login-header p {
    margin: 8px 0 0 0;
    color: var(--muted, #8a8a95);
    font-size: 14px;
  }

  /* Form styling */
  .login-input-group {
    position: relative;
    margin-bottom: 20px;
  }

  .login-input-group svg {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    width: 20px;
    height: 20px;
    color: var(--muted, #8a8a95);
    pointer-events: none;
    transition: color 0.2s;
  }

  .login-input-group input {
    width: 100%;
    height: 52px;
    padding: 0 16px 0 48px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(255, 255, 255, 0.1);
    border-radius: 12px;
    color: #fff;
    font-size: 15px;
    box-sizing: border-box;
    transition: all 0.2s ease;
  }

  .login-input-group input:focus {
    outline: none;
    background: rgba(255, 255, 255, 0.06);
    border-color: var(--v);
    box-shadow: 0 0 0 3px rgba(127, 127, 127, 0.15);
  }

  .login-input-group input:focus + svg {
    color: var(--v);
  }

  .login-btn {
    width: 100%;
    height: 52px;
    border: none;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--v), var(--a));
    color: #fff;
    font-size: 16px;
    font-weight: 600;
    cursor: pointer;
    margin-top: 8px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    box-shadow: 0 8px 24px rgba(127,127,127,0.3);
  }

  .login-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(127,127,127,0.4);
  }
  
  .login-btn:active {
    transform: translateY(0);
  }

  /* Error alert */
  .login-error {
    background: rgba(239, 68, 68, 0.1);
    border: 1px solid rgba(239, 68, 68, 0.2);
    color: #ef4444;
    padding: 12px 16px;
    border-radius: 10px;
    font-size: 14px;
    margin-bottom: 24px;
    display: flex;
    align-items: center;
    gap: 10px;
  }

  .back-link {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    width: 100%;
    margin-top: 24px;
    color: var(--muted, #8a8a95);
    font-size: 14px;
    text-decoration: none;
    transition: color 0.2s;
  }

  .back-link:hover {
    color: #fff;
  }
</style>

<div class="login-container">
  <div class="login-card">
    
    <div class="login-header">
      <div class="login-logo">RJ</div>
      <h1>Welcome back</h1>
      <p>Sign in to manage your portfolio</p>
    </div>

    <?php if ($err): ?>
      <div class="login-error">
        <svg width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
        <?= e($err) ?>
      </div>
    <?php endif; ?>

    <form method="post">
      <?= csrf_field() ?>
      
      <div class="login-input-group">
        <input type="text" name="username" placeholder="Username" autocomplete="username" required autofocus>
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
      </div>

      <div class="login-input-group">
        <input type="password" name="password" placeholder="Password" autocomplete="current-password" required>
        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
      </div>

      <button type="submit" class="login-btn">Sign in</button>
    </form>

    <a href="../index.php" class="back-link">
      <svg width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
      Back to website
    </a>

  </div>
</div>

</main></body></html>