<?php
require __DIR__ . '/inc/layout.php'; require_admin();
require_once __DIR__ . '/../inc/track.php';
$pdo = db(); $vt = visit_totals();
$sum = fn($d) => $pdo->query("SELECT COALESCE(SUM(views),0) v, COALESCE(SUM(uniques),0) u FROM daily_stats WHERE `day` >= CURDATE() - INTERVAL $d DAY")->fetch();
$t = $sum(0); $w = $sum(6); $m = $sum(29);
$returning = (int)$pdo->query('SELECT COUNT(*) FROM visitors WHERE visit_days > 1')->fetchColumn();
$first = $pdo->query('SELECT MIN(`day`) FROM daily_stats')->fetchColumn();
$rows = []; foreach ($pdo->query('SELECT `day`, views, uniques FROM daily_stats WHERE `day` >= CURDATE() - INTERVAL 29 DAY') as $r) $rows[$r['day']] = $r;
$days = []; $max = 1;
for ($i = 29; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $r = $rows[$d] ?? ['views' => 0, 'uniques' => 0]; $days[$d] = $r; $max = max($max, (int)$r['views']); }
admin_head('Visitors', 'stats');
?>

<style>
  /* Force parent containers to full width */
  body > main, body > .main, body > .content, body > .wrapper, body > .container, body > .admin-content, .admin-main, main {
    max-width: 100% !important;
    width: 100% !important;
    flex: 1 1 100% !important;
    margin: 0 !important;
    padding-right: 24px !important;
    box-sizing: border-box !important;
  }

  .stats-wrap { width: 100%; display: flex; flex-direction: column; gap: 20px; }
  
  /* 6-card fluid grid */
  .stats-grid { 
    display: grid; 
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); 
    gap: 16px; 
    width: 100%; 
  }
  
  /* 2-Column layout for chart & table */
  .stats-layout { 
    display: grid; 
    grid-template-columns: 2fr 1fr; 
    gap: 20px; 
    width: 100%; 
    align-items: stretch;
  }
  @media (max-width: 1100px) { .stats-layout { grid-template-columns: 1fr; } }

  /* Modern CSS Bar Chart */
  .chart-container {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    height: 260px;
    gap: 4px;
    margin-top: 20px;
    padding-bottom: 10px;
    border-bottom: 1px solid var(--border, rgba(255,255,255,0.1));
  }
  
  .chart-bar-wrap {
    flex: 1;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    align-items: center;
    position: relative;
    group: bar;
  }
  
  .chart-bar {
    width: 100%;
    max-width: 24px;
    background: rgba(127,127,127,0.15);
    border-radius: 4px 4px 0 0;
    position: relative;
    transition: transform 0.2s ease, filter 0.2s ease;
    cursor: crosshair;
  }
  
  .chart-bar:hover {
    filter: brightness(1.2);
    transform: scaleY(1.02);
  }
  
  .chart-bar-views {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    background: var(--v);
    border-radius: 4px 4px 0 0;
  }
  
  .chart-bar-uniques {
    position: absolute;
    bottom: 0;
    left: 0;
    width: 100%;
    background: var(--a);
    border-radius: 4px 4px 0 0;
    opacity: 0.9;
  }
  
  .chart-label {
    font-size: 10px;
    color: var(--muted, #8a8a95);
    margin-top: 10px;
    white-space: nowrap;
  }
  
  .stat-card { transition: transform 0.2s ease, box-shadow 0.2s ease; }
  .stat-card:hover { transform: translateY(-2px); box-shadow: 0 4px 20px rgba(0,0,0,0.2); }
</style>

<div class="stats-wrap">
  
  <!-- Header -->
  <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px">
    <div>
      <h1 style="margin:0">Visitors</h1>
      <p class="sub" style="margin:6px 0 0">How many people have visited your website<?= $first ? ' since ' . e(date('d M Y', strtotime($first))) : '' ?>.</p>
    </div>
    <a class="btn o s" href="index.php">← Back to Dashboard</a>
  </div>

  <!-- Stat Cards -->
  <div class="stats-grid">
    <div class="stat stat-card"><b><?= number_format($vt['uniques']) ?></b><span>Total visitors</span></div>
    <div class="stat stat-card"><b style="color:var(--v)"><?= number_format($vt['views']) ?></b><span>Total page views</span></div>
    <div class="stat stat-card"><b style="color:var(--a)"><?= number_format($t['u']) ?></b><span>Visitors today</span></div>
    <div class="stat stat-card"><b><?= number_format($w['u']) ?></b><span>Last 7 days</span></div>
    <div class="stat stat-card"><b><?= number_format($m['u']) ?></b><span>Last 30 days</span></div>
    <div class="stat stat-card"><b style="color:var(--r)"><?= number_format($returning) ?></b><span>Returning visitors</span></div>
  </div>

  <!-- Main Content -->
  <div class="stats-layout">
    
    <!-- Chart Card -->
    <div class="card" style="margin:0;display:flex;flex-direction:column">
      <div style="display:flex;justify-content:space-between;align-items:center">
        <h2 style="margin:0">Last 30 days</h2>
        <div style="display:flex;gap:16px;font-size:12px;color:var(--muted,#8a8a95)">
          <span><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--v);margin-right:6px"></span>Views</span>
          <span><span style="display:inline-block;width:8px;height:8px;border-radius:50%;background:var(--a);margin-right:6px"></span>Unique</span>
        </div>
      </div>
      
      <div style="flex:1">
        <div class="chart-container" role="img" aria-label="Bar chart of page views per day">
          <?php foreach ($days as $d => $r): 
            $h = max(2, round($r['views'] / $max * 100)); 
            $hu = $r['views'] ? round($r['uniques'] / $r['views'] * 100) : 0; 
          ?>
            <div class="chart-bar-wrap" title="<?= e(date('D d M', strtotime($d))) ?>: <?= (int)$r['views'] ?> views, <?= (int)$r['uniques'] ?> visitors">
              <div class="chart-bar" style="height: <?= $h ?>%;">
                <div class="chart-bar-views"></div>
                <div class="chart-bar-uniques" style="height: <?= $hu ?>%;"></div>
              </div>
              <?php if (date('j', strtotime($d)) % 5 === 1 || date('j', strtotime($d)) == 1): // Show every 5th label ?>
                <div class="chart-label"><?= e(date('j M', strtotime($d))) ?></div>
              <?php else: ?>
                <div class="chart-label" style="opacity:0">.</div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      <p class="hint" style="margin:16px 0 0 0;text-align:center">Hover over a bar to see exact numbers.</p>
    </div>

    <!-- Daily Numbers Table -->
    <div class="card tw" style="margin:0;display:flex;flex-direction:column">
      <h2 style="margin:0 0 16px 0">Daily numbers</h2>
      <div style="flex:1;overflow-y:auto;max-height:320px">
        <table style="width:100%">
          <tr><th>Date</th><th style="text-align:right">Visitors</th><th style="text-align:right">Views</th></tr>
          <?php foreach (array_reverse($days, true) as $d => $r): if ($d < date('Y-m-d', strtotime('-13 day'))) break; ?>
            <tr>
              <td style="font-weight:500"><?= e(date('D, d M', strtotime($d))) ?></td>
              <td style="text-align:right;font-weight:600;color:var(--a)"><?= (int)$r['uniques'] ?></td>
              <td style="text-align:right;font-weight:600;color:var(--v)"><?= (int)$r['views'] ?></td>
            </tr>
          <?php endforeach; ?>
        </table>
      </div>
    </div>

  </div>

  <!-- Info Card -->
  <div class="card" style="margin:0">
    <h2>How counting works</h2>
    <p class="sub" style="margin:0;max-width:900px">Each person is counted once per day, using a one-way scrambled fingerprint of their network address and browser (no cookies, nothing personal is stored). Search-engine bots, monitoring tools and your own logged-in admin visits are not counted. Reloading the page adds to “page views” but not to “visitors”.</p>
  </div>

</div>

<?php admin_foot();