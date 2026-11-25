<?php
require_once __DIR__ . '/../../inc/init.php';
require_once __DIR__ . '/../../inc/schema.php';
if (session_status() === PHP_SESSION_NONE) {
  session_name('rjadm');
  session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
  session_start();
}
header('X-Frame-Options: DENY'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); header('Cache-Control: no-store'); header('X-Robots-Tag: noindex, nofollow');

function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(24)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf()) . '">'; }
function csrf_check(): void { if (!hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['_csrf'] ?? ''))) { http_response_code(400); exit('Invalid request (security token expired). Go back, refresh and try again.'); } }
function require_admin(): void {
  if (empty($_SESSION['admin'])) { header('Location: login.php'); exit; }
  if (($_SESSION['schema_v'] ?? '') !== SCHEMA_VERSION) { try { migrate(db()); $_SESSION['schema_v'] = SCHEMA_VERSION; } catch (Throwable $e) { error_log('migrate: ' . $e->getMessage()); } }   // upgrades an existing install automatically
}
function flash(?string $m = null, string $t = 'ok') { if ($m !== null) { $_SESSION['flash'] = [$m, $t]; return null; } $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function go(string $u): void { header('Location: ' . $u); exit; }
function unread_count(): int { try { return (int)db()->query('SELECT COUNT(*) FROM messages WHERE is_read = 0')->fetchColumn(); } catch (Throwable $e) { return 0; } }

function admin_head(string $title, string $active = '', bool $nav = true): void {
  $n = $nav ? unread_count() : 0;
  $items = ['dash' => ['index.php', 'Dashboard'], 'stats' => ['stats.php', 'Visitors'], 'projects' => ['manage.php?m=projects', 'Projects'], 'skills' => ['manage.php?m=skills', 'Skills'], 'certificates' => ['manage.php?m=certificates', 'Certificates'], 'education' => ['manage.php?m=education', 'Education'], 'experience' => ['manage.php?m=experience', 'Journey / Work'], 'settings' => ['settings.php', 'Site settings'], 'messages' => ['messages.php', 'Messages'], 'password' => ['password.php', 'Password']];
  echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex"><title>' . e($title) . ' · Admin</title><link rel="stylesheet" href="admin.css"></head><body class="' . ($nav ? '' : 'auth') . '">';
  if ($nav) {
    echo '<div class="shell"><aside><div class="brand"><i>RJ</i><span>Admin</span></div><nav>';
    foreach ($items as $k => [$u, $l]) echo '<a href="' . $u . '" class="' . ($active === $k ? 'on' : '') . '">' . $l . ($k === 'messages' && $n ? '<b class="bd">' . $n . '</b>' : '') . '</a>';
    echo '<hr><a href="../index.php" target="_blank" rel="noopener">View website ↗</a><a href="logout.php">Log out</a></nav></aside><main>';
  } else echo '<main class="solo">';
  if ($f = flash()) echo '<div class="fl ' . e($f[1]) . '">' . e($f[0]) . '</div>';
}
function admin_foot(): void { echo '</main></div></body></html>'; }
