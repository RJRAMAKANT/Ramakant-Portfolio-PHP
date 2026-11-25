<?php
$CFG = require __DIR__ . '/../config.php';
date_default_timezone_set($CFG['timezone'] ?? 'UTC');
mb_internal_encoding('UTF-8');

function db(): PDO {
  static $pdo; global $CFG;
  if (!$pdo) {
    $pdo = new PDO('mysql:host=' . $CFG['db_host'] . ';dbname=' . $CFG['db_name'] . ';charset=utf8mb4', $CFG['db_user'], $CFG['db_pass'], [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]);
  }
  return $pdo;
}
function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function defaults(): array { static $d; return $d ??= require __DIR__ . '/defaults.php'; }
function get_settings(): array {
  $s = defaults()['settings'];
  foreach (db()->query('SELECT k, v FROM settings') as $r) $s[$r['k']] = $r['v'];
  return $s;
}
function get_rows(string $table, bool $onlyVisible = true): array {
  if (!in_array($table, ['projects', 'education', 'experience', 'skills', 'certificates'], true)) return [];
  $sql = 'SELECT * FROM ' . $table . ($onlyVisible ? ' WHERE is_visible = 1' : '') . ' ORDER BY sort_order, id';
  return db()->query($sql)->fetchAll();
}
function lines(string $t): array { return array_values(array_filter(array_map('trim', preg_split('/\R/', $t)), fn($x) => $x !== '')); }
function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45); }
function contact_token(): string { global $CFG; $t = time(); return $t . '.' . hash_hmac('sha256', (string)$t, $CFG['secret']); }
function contact_token_ok(string $tok): bool {
  global $CFG; $p = explode('.', $tok);
  if (count($p) !== 2 || !ctype_digit($p[0])) return false;
  if (!hash_equals(hash_hmac('sha256', $p[0], $CFG['secret']), $p[1])) return false;
  $age = time() - (int)$p[0]; return $age >= 2 && $age <= 7200;
}
function safe_url(string $u): string { $u = trim($u); return preg_match('#^https?://[^\s<>"\']+$#i', $u) ? $u : ''; }
function edu_icon(string $k): string {
  $i = [
    'cap'  => '<path class="mv" d="M2 9l10-5 10 5-10 5z"/><path class="a" d="M6 11.5V16c0 1.5 3 3 6 3s6-1.5 6-3v-4.5M22 9v6"/>',
    'book' => '<path d="M4 5c3-1 5-1 8 1 3-2 5-2 8-1v13c-3-1-5-1-8 1-3-2-5-2-8-1z"/><path class="a pu" d="M12 6v13"/>',
    'cert' => '<circle class="pu" cx="12" cy="9" r="5"/><path class="a" d="M9 13.5L8 21l4-2 4 2-1-7.5"/>'];
  return '<svg viewBox="0 0 24 24">' . ($i[$k] ?? $i['cap']) . '</svg>';
}

// ---------- logo library (assets/logos/*.png) ----------
function logo_list(): array {
  static $L; if ($L !== null) return $L;
  $special = ['sql-server' => 'SQL Server', 'html5' => 'HTML5', 'css3' => 'CSS3', 'javascript' => 'JavaScript', 'mysql' => 'MySQL', 'github' => 'GitHub', 'intellij' => 'IntelliJ IDEA', 'postgresql' => 'PostgreSQL', 'mongodb' => 'MongoDB', 'nodejs' => 'Node.js', 'vscode' => 'VS Code', 'aws' => 'AWS', 'cplusplus' => 'C++', 'c' => 'C', 'typescript' => 'TypeScript', 'vuejs' => 'Vue.js', 'angular' => 'Angular', 'tailwindcss' => 'Tailwind CSS', 'php' => 'PHP', 'npm' => 'npm', 'android-studio' => 'Android Studio', 'spring-boot' => 'Spring Boot'];
  $L = [];
  foreach (glob(__DIR__ . '/../assets/logos/*.png') ?: [] as $f) { $s = basename($f, '.png'); if (preg_match('/^[a-z0-9-]+$/', $s)) $L[$s] = $special[$s] ?? ucwords(str_replace('-', ' ', $s)); }
  asort($L, SORT_NATURAL | SORT_FLAG_CASE); return $L;
}
function logos_clean($v, int $max = 6): array {
  $arr = is_array($v) ? $v : explode(',', (string)$v); $ok = logo_list(); $out = [];
  foreach ($arr as $s) { $s = trim((string)$s); if (isset($ok[$s]) && !in_array($s, $out, true)) $out[] = $s; }
  return array_slice($out, 0, $max);
}
function safe_upload(string $p): string { return preg_match('#^uploads/[A-Za-z0-9_.-]+$#', $p) ? $p : ''; }
function default_rows(string $table): array {
  $D = defaults(); $rows = [];
  if ($table === 'skills') foreach ($D['skills'] as $i => $r) $rows[] = ['id' => $i + 1, 'kind' => $r[0], 'name' => $r[1], 'percent' => $r[2], 'logos' => $r[3], 'icon' => $r[4], 'image' => '', 'sort_order' => $i + 1, 'is_visible' => 1];
  if ($table === 'certificates') foreach ($D['certificates'] as $i => $r) $rows[] = ['id' => $i + 1, 'title' => $r[0], 'issuer' => $r[1], 'issued_on' => $r[2], 'credential_id' => $r[3], 'credential_url' => $r[4], 'description' => $r[5], 'image' => '', 'sort_order' => $i + 1, 'is_visible' => 1];
  return $rows;
}
