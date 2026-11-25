<?php
// Privacy-friendly visitor counter: no cookies, no raw IPs (only a salted hash), bots and the admin are ignored.
function track_visit(): void {
  global $CFG;
  if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' || !empty($_COOKIE['rjadm'])) return;
  $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
  if ($ua === '' || preg_match('/bot|crawl|spider|slurp|preview|monitor|uptime|curl|wget|python|java\/|httpclient|headless|lighthouse|pingdom|facebookexternalhit/i', $ua)) return;
  $pdo = db(); $today = date('Y-m-d');
  $h = substr(hash_hmac('sha256', client_ip() . '|' . $ua, $CFG['secret']), 0, 32);
  $st = $pdo->prepare('SELECT last_seen FROM visitors WHERE vhash = ?'); $st->execute([$h]); $row = $st->fetch(); $newToday = 0;
  if (!$row) { $pdo->prepare('INSERT IGNORE INTO visitors (vhash, first_seen, last_seen, visit_days) VALUES (?,?,?,1)')->execute([$h, $today, $today]); $newToday = 1; }
  elseif ($row['last_seen'] !== $today) { $pdo->prepare('UPDATE visitors SET last_seen = ?, visit_days = visit_days + 1 WHERE vhash = ?')->execute([$today, $h]); $newToday = 1; }
  $pdo->prepare('INSERT INTO daily_stats (`day`, views, uniques) VALUES (?, 1, ?) ON DUPLICATE KEY UPDATE views = views + 1, uniques = uniques + VALUES(uniques)')->execute([$today, $newToday]);
}
function visit_totals(): array {
  $p = db();
  return ['views' => (int)$p->query('SELECT COALESCE(SUM(views),0) FROM daily_stats')->fetchColumn(), 'uniques' => (int)$p->query('SELECT COUNT(*) FROM visitors')->fetchColumn()];
}
