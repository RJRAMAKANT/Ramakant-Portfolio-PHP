<?php
// Database structure + one-time seeding. Safe to run many times (only creates what is missing).
const SCHEMA_VERSION = '2';
function schema_statements(): array {
  $e = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4';
  return [
    'settings' => "CREATE TABLE IF NOT EXISTS settings (k VARCHAR(64) NOT NULL PRIMARY KEY, v MEDIUMTEXT) $e",
    'projects' => "CREATE TABLE IF NOT EXISTS projects (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(160) NOT NULL, icon VARCHAR(20) NOT NULL DEFAULT 'heart', cats VARCHAR(120) NOT NULL DEFAULT 'web', short_desc VARCHAR(300) NOT NULL, long_desc TEXT, tags VARCHAR(300) NOT NULL DEFAULT '', sort_order INT NOT NULL DEFAULT 0, is_visible TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) $e",
    'education' => "CREATE TABLE IF NOT EXISTS education (id INT AUTO_INCREMENT PRIMARY KEY, icon VARCHAR(10) NOT NULL DEFAULT 'cap', period VARCHAR(60) NOT NULL DEFAULT '', title VARCHAR(160) NOT NULL, institute VARCHAR(160) NOT NULL DEFAULT '', description VARCHAR(400) NOT NULL DEFAULT '', sort_order INT NOT NULL DEFAULT 0, is_visible TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) $e",
    'experience' => "CREATE TABLE IF NOT EXISTS experience (id INT AUTO_INCREMENT PRIMARY KEY, period VARCHAR(60) NOT NULL DEFAULT '', title VARCHAR(160) NOT NULL, description VARCHAR(600) NOT NULL DEFAULT '', sort_order INT NOT NULL DEFAULT 0, is_visible TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) $e",
    'messages' => "CREATE TABLE IF NOT EXISTS messages (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(160) NOT NULL, topic VARCHAR(60) NOT NULL DEFAULT '', message TEXT NOT NULL, ip VARCHAR(45) NOT NULL DEFAULT '', user_agent VARCHAR(255) NOT NULL DEFAULT '', is_read TINYINT(1) NOT NULL DEFAULT 0, emailed TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY idx_ip (ip, created_at)) $e",
    'admins' => "CREATE TABLE IF NOT EXISTS admins (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(60) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) $e",
    'login_attempts' => "CREATE TABLE IF NOT EXISTS login_attempts (id INT AUTO_INCREMENT PRIMARY KEY, ip VARCHAR(45) NOT NULL, attempted_at INT NOT NULL, KEY idx_ip (ip, attempted_at)) $e",
    // ---- added in version 2 ----
    'skills' => "CREATE TABLE IF NOT EXISTS skills (id INT AUTO_INCREMENT PRIMARY KEY, kind VARCHAR(8) NOT NULL DEFAULT 'logo', name VARCHAR(80) NOT NULL, percent TINYINT UNSIGNED NOT NULL DEFAULT 0, logos VARCHAR(200) NOT NULL DEFAULT '', icon VARCHAR(20) NOT NULL DEFAULT '', image VARCHAR(160) NOT NULL DEFAULT '', sort_order INT NOT NULL DEFAULT 0, is_visible TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) $e",
    'certificates' => "CREATE TABLE IF NOT EXISTS certificates (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(180) NOT NULL, issuer VARCHAR(160) NOT NULL DEFAULT '', issued_on VARCHAR(60) NOT NULL DEFAULT '', credential_id VARCHAR(120) NOT NULL DEFAULT '', credential_url VARCHAR(300) NOT NULL DEFAULT '', description VARCHAR(600) NOT NULL DEFAULT '', image VARCHAR(160) NOT NULL DEFAULT '', sort_order INT NOT NULL DEFAULT 0, is_visible TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) $e",
    'visitors' => "CREATE TABLE IF NOT EXISTS visitors (vhash CHAR(32) NOT NULL PRIMARY KEY, first_seen DATE NOT NULL, last_seen DATE NOT NULL, visit_days INT NOT NULL DEFAULT 1) $e",
    'daily_stats' => "CREATE TABLE IF NOT EXISTS daily_stats (`day` DATE NOT NULL PRIMARY KEY, views INT NOT NULL DEFAULT 0, uniques INT NOT NULL DEFAULT 0) $e",
  ];
}
function table_exists(PDO $pdo, string $t): bool { $s = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?'); $s->execute([$t]); return (int)$s->fetchColumn() > 0; }
function migrate(PDO $pdo): void {
  $D = defaults();
  foreach (schema_statements() as $name => $sql) {
    $existed = table_exists($pdo, $name);
    $pdo->exec($sql);
    if ($existed) continue;                       // seed ONLY tables that were just created
    if ($name === 'skills') { $s = $pdo->prepare('INSERT INTO skills (kind, name, percent, logos, icon, sort_order) VALUES (?,?,?,?,?,?)'); foreach ($D['skills'] as $i => $r) $s->execute([$r[0], $r[1], $r[2], $r[3], $r[4], $i + 1]); }
    if ($name === 'certificates') { $s = $pdo->prepare('INSERT INTO certificates (title, issuer, issued_on, credential_id, credential_url, description, sort_order) VALUES (?,?,?,?,?,?,?)'); foreach ($D['certificates'] as $i => $r) $s->execute([$r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $i + 1]); }
  }
}
