<?php
require __DIR__ . '/inc/layout.php'; require_admin();
require_once __DIR__ . '/../inc/track.php';
$pdo = db();
$cnt = fn($t, $w = '') => (int)$pdo->query("SELECT COUNT(*) FROM $t $w")->fetchColumn();
$recent = $pdo->query('SELECT id, name, topic, message, is_read, emailed, created_at FROM messages ORDER BY id DESC LIMIT 6')->fetchAll();
$vt     = visit_totals();
$today  = $pdo->query("SELECT views, uniques FROM daily_stats WHERE `day` = CURDATE()")->fetch() ?: ['views' => 0, 'uniques' => 0];
$unread = unread_count();

/* ---- 14-day traffic series for the hero chart ---- */
$days = [];
for ($i = 13; $i >= 0; $i--) $days[date('Y-m-d', strtotime("-$i day"))] = ['views' => 0, 'uniques' => 0];
foreach ($pdo->query("SELECT `day`, views, uniques FROM daily_stats WHERE `day` >= CURDATE() - INTERVAL 13 DAY") as $r) {
  $days[$r['day']] = ['views' => (int)$r['views'], 'uniques' => (int)$r['uniques']];
}
$labels = array_keys($days);
$vals   = array_values($days);
$maxV   = max(1, max(array_column($vals, 'views')));
$W = 800; $H = 220; $padY = 20; $n = count($vals); 
$pts = [];
foreach ($vals as $i => $v) {
  $x  = $n > 1 ? $i / ($n - 1) * $W : 0;
  $yv = $H - $padY - ($v['views']   / $maxV) * ($H - $padY * 2);
  $yu = $H - $padY - ($v['uniques'] / $maxV) * ($H - $padY * 2);
  $pts[] = ['x' => round($x, 1), 'yv' => round($yv, 1), 'yu' => round($yu, 1)];
}
$smooth = function (array $p, string $k): string {
  if (!$p) return '';
  if (count($p) === 1) return "M {$p[0]['x']},{$p[0][$k]}";
  $d = "M {$p[0]['x']},{$p[0][$k]}";
  for ($i = 0; $i < count($p) - 1; $i++) {
    $a = $p[$i]; $b = $p[$i + 1]; $cx = ($a['x'] + $b['x']) / 2;
    $d .= " C {$cx},{$a[$k]} {$cx},{$b[$k]} {$b['x']},{$b[$k]}";
  }
  return $d;
};
$viewsPath = $smooth($pts, 'yv');
$uniqPath  = $smooth($pts, 'yu');
$areaPath  = $viewsPath . " L {$pts[$n - 1]['x']},{$H} L {$pts[0]['x']},{$H} Z";
$weekV = array_sum(array_column(array_slice($vals, -7), 'views'));
$weekU = array_sum(array_column(array_slice($vals, -7), 'uniques'));
$prevV = array_sum(array_column(array_slice($vals, -14, 7), 'views'));
$trend = $prevV > 0 ? (int)round((($weekV - $prevV) / $prevV) * 100) : ($weekV > 0 ? 100 : 0);

/* ---- content snapshot for the side panel ---- */
$snap = [
  ['Projects',     $cnt('projects'),     'var(--v)'],
  ['Skills',       $cnt('skills'),       'var(--a)'],
  ['Certificates', $cnt('certificates'), 'var(--r)'],
  ['Messages',     $cnt('messages'),     'var(--v)'],
];
$snapMax = max(1, max(array_column($snap, 1)));

admin_head('Dashboard', 'dash');
?>
<style>
  /* 1. FORCE THE PARENT LAYOUT TO BE FULL WIDTH */
  body > main, 
  body > .main, 
  body > .content, 
  body > .wrapper, 
  body > .container, 
  body > .admin-content, 
  .admin-main, 
  main {
    max-width: 100% !important;
    width: 100% !important;
    flex: 1 1 100% !important;
    margin: 0 !important;
    padding-right: 24px !important;
    box-sizing: border-box !important;
  }

  .dash-wrap { 
      width: 100%; 
      display: flex; 
      flex-direction: column; 
      gap: 20px; 
  }
  
  /* 2. PERFECT 5x2 GRID FOR 10 CARDS */
  .dash-stats { 
    display: grid; 
    grid-template-columns: repeat(5, 1fr); 
    gap: 16px; 
    width: 100%; 
  }
  
  @media (max-width: 1400px) { .dash-stats { grid-template-columns: repeat(4, 1fr); } }
  @media (max-width: 1100px) { .dash-stats { grid-template-columns: repeat(3, 1fr); } }
  @media (max-width: 800px)  { .dash-stats { grid-template-columns: repeat(2, 1fr); } }
  @media (max-width: 500px)  { .dash-stats { grid-template-columns: 1fr; } }

  /* 3. BOTTOM GRID - FULL WIDTH */
  .dash-bottom { 
    display: grid; 
    grid-template-columns: 2fr 1fr; 
    gap: 20px; 
    width: 100%; 
    align-items: stretch;
  }
  @media (max-width: 1024px) { .dash-bottom { grid-template-columns: 1fr; } }
  
  /* 4. POLISH */
  .chart-container { 
    padding: 24px 24px 10px; 
    background: var(--card-bg, #12121a); 
    border-radius: 12px; 
    border: 1px solid var(--border, rgba(255,255,255,0.08)); 
    overflow: hidden; 
    width: 100%;
    box-sizing: border-box;
  }
  .stat-card {
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }
  .stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 20px rgba(0,0,0,0.2);
  }
  
  /* Fixed table layout to prevent overflow */
  .msg-table { width: 100%; table-layout: fixed; }
  .msg-table th:nth-child(1), .msg-table td:nth-child(1) { width: 25%; }
  .msg-table th:nth-child(2), .msg-table td:nth-child(2) { width: 20%; }
  .msg-table th:nth-child(4), .msg-table td:nth-child(4) { width: 20%; }
  
  @keyframes dashPulse { 0%,100% { opacity: 1 } 50% { opacity: .35 } }
</style>

<div class="dash-wrap">

  <!-- Header -->
  <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px;margin-bottom:4px">
    <div>
      <h1 style="margin:0;display:flex;align-items:center;gap:12px;flex-wrap:wrap">
        Welcome back, <?= e($_SESSION['admin']['user']) ?>
        <?php if ($unread): ?>
          <span style="font-size:12px;font-weight:700;background:var(--r);color:#fff;padding:4px 10px;border-radius:99px;box-shadow:0 2px 10px rgba(255,0,0,0.2)"><?= $unread ?> new</span>
        <?php endif; ?>
      </h1>
      <p class="sub" style="margin:6px 0 0">Everything you change here appears on your website instantly.</p>
    </div>
    <span class="tag" style="padding:8px 14px;font-size:13px"><?= date('D, j M Y') ?></span>
  </div>

  <!-- Hero Chart -->
  <div class="chart-container">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:16px;flex-wrap:wrap;margin-bottom:16px">
      <div>
        <div style="display:flex;align-items:center;gap:8px;font-size:11px;letter-spacing:.12em;text-transform:uppercase;color:var(--muted,#8a8a95);font-weight:700">
          <span style="width:8px;height:8px;border-radius:50%;background:var(--v);box-shadow:0 0 0 4px rgba(127,127,127,.14);animation:dashPulse 2s infinite"></span>
          Traffic Overview
        </div>
        <div style="display:flex;align-items:baseline;gap:10px;margin-top:8px">
          <b style="font-size:42px;line-height:1;color:var(--v)"><?= number_format($vt['uniques']) ?></b>
          <span style="font-size:14px;color:var(--muted,#8a8a95)">total visitors</span>
        </div>
        <div style="display:flex;gap:22px;margin-top:16px;flex-wrap:wrap;font-size:13px">
          <span><b style="color:var(--v)"><?= number_format($weekU) ?></b> <small style="color:var(--muted,#8a8a95)">visitors · 7d</small></span>
          <span><b style="color:var(--a)"><?= number_format($weekV) ?></b> <small style="color:var(--muted,#8a8a95)">views · 7d</small></span>
          <span><b style="color:var(--r)"><?= number_format($today['uniques']) ?></b> <small style="color:var(--muted,#8a8a95)">today</small></span>
          <span style="font-weight:700;color:<?= $trend >= 0 ? 'var(--v)' : 'var(--r)' ?>">
            <?= $trend >= 0 ? '▲' : '▼' ?> <?= abs($trend) ?>%
            <small style="color:var(--muted,#8a8a95);font-weight:400">vs prev week</small>
          </span>
        </div>
      </div>
      <a class="btn o s" href="stats.php">Full report →</a>
    </div>

    <!-- Chart SVG -->
    <div style="position:relative;width:100%">
      <svg viewBox="0 0 <?= $W ?> <?= $H ?>" preserveAspectRatio="none" style="display:block;width:100%;height:220px;overflow:visible">
        <defs>
          <linearGradient id="areaGrad" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0%" style="stop-color:var(--v);stop-opacity:.25"/>
            <stop offset="100%" style="stop-color:var(--v);stop-opacity:0"/>
          </linearGradient>
        </defs>
        <path d="M 0,<?= $H-$padY ?> L <?= $W ?>,<?= $H-$padY ?>" style="fill:none;stroke:var(--border,rgba(255,255,255,0.05));stroke-width:1;vector-effect:non-scaling-stroke"/>
        <path d="M 0,<?= $H/2 ?> L <?= $W ?>,<?= $H/2 ?>" style="fill:none;stroke:var(--border,rgba(255,255,255,0.05));stroke-width:1;vector-effect:non-scaling-stroke"/>
        <path d="<?= $areaPath ?>" style="fill:url(#areaGrad)"/>
        <path d="<?= $viewsPath ?>" style="fill:none;stroke:var(--v);stroke-width:2.5;stroke-linejoin:round;stroke-linecap:round;vector-effect:non-scaling-stroke"/>
        <path d="<?= $uniqPath ?>" style="fill:none;stroke:var(--a);stroke-width:2;stroke-dasharray:4 4;stroke-linejoin:round;stroke-linecap:round;opacity:.9;vector-effect:non-scaling-stroke"/>
      </svg>
    </div>

    <div style="display:flex;justify-content:space-between;font-size:11px;color:var(--muted,#8a8a95);margin-top:10px;padding-bottom:8px">
      <?php foreach ($labels as $i => $d): if ($i % 2 !== 0) continue; ?>
        <span><?= e(date('j M', strtotime($d))) ?></span>
      <?php endforeach; ?>
    </div>
    
    <div style="display:flex;gap:18px;font-size:11px;color:var(--muted,#8a8a95);border-top:1px solid var(--border,rgba(255,255,255,0.05));padding-top:12px">
      <span><span style="display:inline-block;width:12px;height:3px;background:var(--v);border-radius:2px;vertical-align:middle;margin-right:6px"></span>Page views</span>
      <span><span style="display:inline-block;width:12px;height:3px;background:var(--a);border-radius:2px;vertical-align:middle;margin-right:6px;opacity:.9"></span>Unique visitors</span>
    </div>
  </div>

  <!-- 10 Stat Cards (Perfect 5x2 Grid) -->
  <div class="dash-stats">
    <a class="stat stat-card" href="stats.php"><b><?= number_format($vt['uniques']) ?></b><span>Total visitors</span></a>
    <a class="stat stat-card" href="stats.php"><b style="color:var(--v)"><?= number_format($vt['views']) ?></b><span>Total page views</span></a>
    <a class="stat stat-card" href="stats.php"><b style="color:var(--a)"><?= number_format($today['uniques']) ?></b><span>Visitors today</span></a>
    <div class="stat stat-card"><b><?= $cnt('projects') ?></b><span>Projects</span></div>
    <div class="stat stat-card"><b><?= $cnt('skills') ?></b><span>Skills</span></div>
    
    <div class="stat stat-card"><b><?= $cnt('certificates') ?></b><span>Certificates</span></div>
    <div class="stat stat-card"><b><?= $cnt('education') ?></b><span>Education</span></div>
    <div class="stat stat-card"><b><?= $cnt('experience') ?></b><span>Journey / Work</span></div>
    <div class="stat stat-card"><b><?= $cnt('messages') ?></b><span>Messages</span></div>
    <div class="stat stat-card"><b style="color:var(--r)"><?= $unread ?></b><span>Unread messages</span></div>
  </div>

  <!-- Bottom Section -->
  <div class="dash-bottom">
    
    <!-- Latest Messages Column -->
    <div class="card" style="margin:0;display:flex;flex-direction:column">
      <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:16px">
        <h2 style="margin:0">Latest messages</h2>
        <a class="btn o s" href="messages.php">View all →</a>
      </div>
      
      <div style="flex:1">
      <?php if (!$recent): ?>
        <p class="sub" style="margin:0">No messages yet. When someone uses your contact form, it appears here and is emailed to you.</p>
      <?php else: ?>
      <div class="tw" style="width:100%;overflow-x:auto">
        <table class="msg-table">
          <tr><th>From</th><th>Topic</th><th>Message</th><th>Date</th></tr>
          <?php foreach ($recent as $m): ?>
          <tr class="<?= $m['is_read'] ? '' : 'unread' ?>">
            <td>
              <div style="display:flex;align-items:center;gap:10px;min-width:0">
                <div style="width:32px;height:32px;border-radius:50%;background:linear-gradient(135deg,var(--v),var(--a));color:#fff;display:grid;place-items:center;font-weight:700;font-size:13px;flex-shrink:0"><?= e(mb_strtoupper(mb_substr($m['name'], 0, 1))) ?></div>
                <a href="messages.php?id=<?= $m['id'] ?>" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block;font-weight:600"><?= e($m['name']) ?></a>
              </div>
            </td>
            <td><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block"><?= e($m['topic']) ?></span></td>
            <td><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block;color:var(--muted,#8a8a95)"><?= e(mb_strimwidth($m['message'], 0, 50, '…')) ?></span></td>
            <td style="white-space:nowrap;font-size:12px"><?= e(date('d M, H:i', strtotime($m['created_at']))) ?></td>
          </tr>
          <?php endforeach; ?>
        </table>
      </div>
      <?php endif; ?>
      </div>
    </div>

    <!-- Side Panel Column -->
    <div style="display:flex;flex-direction:column;gap:20px">
      <!-- Content Snapshot -->
      <div class="card" style="margin:0;flex:1">
        <h2 style="margin:0 0 4px">Content at a glance</h2>
        <p class="sub" style="margin:0 0 16px">Everything published on your website.</p>
        <?php foreach ($snap as [$label, $val, $color]): ?>
          <div style="margin:16px 0">
            <div style="display:flex;justify-content:space-between;font-size:13px;margin-bottom:6px">
              <span style="font-weight:500"><?= e($label) ?></span>
              <b style="color:<?= $color ?>;font-size:14px"><?= (int)$val ?></b>
            </div>
            <div style="height:8px;background:rgba(127,127,127,.15);border-radius:99px;overflow:hidden">
              <div style="height:100%;width:<?= round($val / $snapMax * 100) ?>%;background:<?= $color ?>;border-radius:99px;transition:width 0.5s ease"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Quick Actions -->
      <div class="card" style="margin:0">
        <h2 style="margin:0 0 12px">Quick actions</h2>
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px">
          <a class="btn" href="manage.php?m=projects&a=edit" style="justify-content:center">+ Project</a>
          <a class="btn o" href="manage.php?m=certificates&a=edit" style="justify-content:center">+ Certificate</a>
          <a class="btn o" href="manage.php?m=skills&a=edit" style="justify-content:center">+ Skill</a>
          <a class="btn o" href="manage.php?m=experience&a=edit" style="justify-content:center">+ Journey</a>
          <a class="btn o" href="manage.php?m=education&a=edit" style="justify-content:center">+ Education</a>
          <a class="btn o" href="settings.php" style="justify-content:center">Settings</a>
        </div>
      </div>
    </div>

  </div>
</div>

<?php admin_foot();