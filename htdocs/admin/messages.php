<?php
require __DIR__ . '/inc/layout.php'; require_admin();
$pdo = db(); $id = (int)($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check(); $do = $_POST['do'] ?? ''; $pid = (int)($_POST['id'] ?? 0);
  if ($do === 'delete' && $pid) { $pdo->prepare('DELETE FROM messages WHERE id = ?')->execute([$pid]); flash('Message deleted.'); }
  elseif ($do === 'read' && $pid) $pdo->prepare('UPDATE messages SET is_read = 1 WHERE id = ?')->execute([$pid]);
  elseif ($do === 'unread' && $pid) { $pdo->prepare('UPDATE messages SET is_read = 0 WHERE id = ?')->execute([$pid]); flash('Marked as unread.'); }
  elseif ($do === 'allread') { $pdo->exec('UPDATE messages SET is_read = 1'); flash('All messages marked as read.'); }
  go('messages.php' . (!empty($_POST['back']) ? '?' . http_build_query(['f' => $_POST['back']]) : ''));
}
if ($id) {
  $s = $pdo->prepare('SELECT * FROM messages WHERE id = ?'); $s->execute([$id]); $m = $s->fetch();
  if (!$m) go('messages.php');
  $pdo->prepare('UPDATE messages SET is_read = 1 WHERE id = ?')->execute([$id]);
  admin_head('Message', 'messages');
  $subj = rawurlencode('Re: ' . $m['topic']); $body = rawurlencode("Hi {$m['name']},\n\n\n\n--- Your message ---\n" . $m['message']);
?>
<style>
  /* Force full width */
  body > main, body > .main, body > .content, body > .wrapper, body > .container, body > .admin-content, .admin-main, main {
    max-width: 100% !important; width: 100% !important; flex: 1 1 100% !important; margin: 0 !important; padding-right: 24px !important; box-sizing: border-box !important;
  }
  .dash-wrap { width: 100%; display: flex; flex-direction: column; gap: 20px; }
  
  /* Single Message View */
  .msg-header { display: flex; align-items: center; gap: 16px; margin-bottom: 24px; }
  .msg-avatar { width: 54px; height: 54px; border-radius: 50%; background: linear-gradient(135deg,var(--v),var(--a)); color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 22px; flex-shrink: 0; }
  .msg-body { background: rgba(127,127,127,0.05); border: 1px solid var(--border, rgba(255,255,255,0.08)); border-radius: 12px; padding: 24px; font-size: 15px; line-height: 1.6; white-space: pre-wrap; margin: 24px 0; }
  
  /* Table styling */
  .msg-table { width: 100%; table-layout: fixed; border-collapse: collapse; }
  .msg-table th { text-align: left; padding: 12px 16px; border-bottom: 1px solid var(--border, rgba(255,255,255,0.08)); color: var(--muted, #8a8a95); font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; }
  .msg-table td { padding: 16px; border-bottom: 1px solid var(--border, rgba(255,255,255,0.04)); vertical-align: middle; }
  .msg-table tr:hover { background: rgba(127,127,127,0.03); }
  .msg-table tr.unread { background: rgba(127,127,127,0.06); }
  .msg-table tr.unread td:nth-child(2) { font-weight: 700; color: #fff; }
  
  /* Column Widths */
  .msg-table th:nth-child(1), .msg-table td:nth-child(1) { width: 28%; }
  .msg-table th:nth-child(2), .msg-table td:nth-child(2) { width: 20%; }
  .msg-table th:nth-child(4), .msg-table td:nth-child(4) { width: 15%; }
  .msg-table th:nth-child(5), .msg-table td:nth-child(5) { width: 10%; text-align: center; }
  .msg-table th:nth-child(6), .msg-table td:nth-child(6) { width: 10%; text-align: right; }
</style>

<div class="dash-wrap">
  <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px">
    <div>
      <h1 style="margin:0"><?= e($m['topic']) ?></h1>
      <p class="sub" style="margin:6px 0 0"><a href="messages.php" style="color:var(--v);text-decoration:none">← Back to inbox</a></p>
    </div>
  </div>

  <div class="card" style="margin:0;padding:32px">
    <div class="msg-header">
      <div class="msg-avatar"><?= e(mb_strtoupper(mb_substr($m['name'], 0, 1))) ?></div>
      <div>
        <h2 style="margin:0 0 4px 0;font-size:18px"><?= e($m['name']) ?></h2>
        <div style="font-size:14px;color:var(--muted,#8a8a95)">
          <a href="mailto:<?= e($m['email']) ?>" style="color:var(--a);text-decoration:none"><?= e($m['email']) ?></a> · 
          <?= e(date('d M Y, H:i', strtotime($m['created_at']))) ?> · 
          IP <?= e($m['ip']) ?> · 
          Email: <?= $m['emailed'] ? '<span class="tag on">sent</span>' : '<span class="tag">not sent</span>' ?>
        </div>
      </div>
    </div>

    <div class="msg-body"><?= e($m['message']) ?></div>

    <div class="acts" style="margin-top:24px; display:flex; gap:12px; flex-wrap:wrap">
      <a class="btn" href="mailto:<?= e($m['email']) ?>?subject=<?= $subj ?>&body=<?= $body ?>">↩ Reply by email</a>
      
      <form method="post" class="inl" style="margin:0">
        <?= csrf_field() ?><input type="hidden" name="do" value="unread"><input type="hidden" name="id" value="<?= $m['id'] ?>">
        <button class="btn o">Mark as unread</button>
      </form>
      
      <form method="post" class="inl" style="margin:0" onsubmit="return confirm('Delete this message permanently?')">
        <?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= $m['id'] ?>">
        <button class="btn d" style="background:rgba(239, 68, 68, 0.1); color:#ef4444; border:1px solid rgba(239, 68, 68, 0.2)">Delete</button>
      </form>
    </div>
  </div>
</div>

<?php admin_foot(); exit; }

$f = ($_GET['f'] ?? '') === 'unread' ? 'unread' : 'all'; $per = 20; $p = max(1, (int)($_GET['p'] ?? 1));
$where = $f === 'unread' ? 'WHERE is_read = 0' : '';
$total = (int)$pdo->query("SELECT COUNT(*) FROM messages $where")->fetchColumn(); $pages = max(1, (int)ceil($total / $per)); $p = min($p, $pages);
$rows = $pdo->query("SELECT * FROM messages $where ORDER BY id DESC LIMIT $per OFFSET " . (($p - 1) * $per))->fetchAll();
admin_head('Messages', 'messages');
?>
<style>
  body > main, body > .main, body > .content, body > .wrapper, body > .container, body > .admin-content, .admin-main, main {
    max-width: 100% !important; width: 100% !important; flex: 1 1 100% !important; margin: 0 !important; padding-right: 24px !important; box-sizing: border-box !important;
  }
  .dash-wrap { width: 100%; display: flex; flex-direction: column; gap: 20px; }
  
  /* Table styling */
  .msg-table { width: 100%; table-layout: fixed; border-collapse: collapse; }
  .msg-table th { text-align: left; padding: 16px; border-bottom: 1px solid var(--border, rgba(255,255,255,0.08)); color: var(--muted, #8a8a95); font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.05em; }
  .msg-table td { padding: 16px; border-bottom: 1px solid var(--border, rgba(255,255,255,0.04)); vertical-align: middle; }
  .msg-table tr:hover { background: rgba(127,127,127,0.03); }
  .msg-table tr.unread { background: rgba(127,127,127,0.06); }
  .msg-table tr.unread td:nth-child(2) { font-weight: 700; color: #fff; }
  
  /* Column Widths */
  .msg-table th:nth-child(1), .msg-table td:nth-child(1) { width: 28%; }
  .msg-table th:nth-child(2), .msg-table td:nth-child(2) { width: 20%; }
  .msg-table th:nth-child(4), .msg-table td:nth-child(4) { width: 15%; }
  .msg-table th:nth-child(5), .msg-table td:nth-child(5) { width: 10%; text-align: center; }
  .msg-table th:nth-child(6), .msg-table td:nth-child(6) { width: 10%; text-align: right; }
</style>

<div class="dash-wrap">
  
  <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px">
    <div>
      <h1 style="margin:0">Messages</h1>
      <p class="sub" style="margin:6px 0 0">Messages sent from your contact form. Each one is also emailed to you.</p>
    </div>
  </div>

  <!-- Toolbar -->
  <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px">
    <div style="display:flex;gap:8px">
      <a class="btn <?= $f === 'all' ? '' : 'o' ?>" href="messages.php">All (<?= (int)$pdo->query('SELECT COUNT(*) FROM messages')->fetchColumn() ?>)</a>
      <a class="btn <?= $f === 'unread' ? '' : 'o' ?>" href="messages.php?f=unread">Unread (<?= unread_count() ?>)</a>
    </div>
    
    <?php if ($rows): ?>
    <form method="post" class="inl" style="margin:0">
      <?= csrf_field() ?><input type="hidden" name="do" value="allread">
      <button class="btn o s">✓ Mark all as read</button>
    </form>
    <?php endif; ?>
  </div>

  <!-- Messages Table -->
  <div class="card tw" style="margin:0;padding:0;overflow:hidden">
    <?php if (!$rows): ?>
      <p class="sub" style="padding:24px;margin:0">No messages found.</p>
    <?php else: ?>
      <table class="msg-table">
        <tr>
          <th>From</th>
          <th>Topic</th>
          <th>Message</th>
          <th>Date</th>
          <th>Email</th>
          <th></th>
        </tr>
        <?php foreach ($rows as $m): ?>
        <tr class="<?= $m['is_read'] ? '' : 'unread' ?>">
          <td>
            <div style="display:flex;align-items:center;gap:12px;min-width:0">
              <div style="width:36px;height:36px;border-radius:50%;background:linear-gradient(135deg,var(--v),var(--a));color:#fff;display:grid;place-items:center;font-weight:700;font-size:14px;flex-shrink:0"><?= e(mb_strtoupper(mb_substr($m['name'], 0, 1))) ?></div>
              <div style="min-width:0">
                <a href="messages.php?id=<?= $m['id'] ?>" style="display:block;font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;color:#fff;text-decoration:none"><?= e($m['name']) ?></a>
                <span class="hint" style="display:block;white-space:nowrap;overflow:hidden;text-overflow:ellipsis"><?= e($m['email']) ?></span>
              </div>
            </div>
          </td>
          <td><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block"><?= e($m['topic']) ?></span></td>
          <td><span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;display:block;color:var(--muted,#8a8a95)"><?= e(mb_strimwidth($m['message'], 0, 60, '…')) ?></span></td>
          <td style="white-space:nowrap;font-size:13px"><?= e(date('d M, H:i', strtotime($m['created_at']))) ?></td>
          <td><?= $m['emailed'] ? '<span class="tag on">sent</span>' : '<span class="tag">no</span>' ?></td>
          <td>
            <form method="post" class="inl" style="margin:0" onsubmit="return confirm('Delete this message?')">
              <?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= $m['id'] ?>"><input type="hidden" name="back" value="<?= e($f) ?>">
              <button class="btn o s" style="color:#ef4444;border-color:rgba(239, 68, 68, 0.3);padding:6px 12px">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </table>
    <?php endif; ?>
  </div>

  <!-- Pagination -->
  <?php if ($pages > 1): ?>
    <div style="display:flex;justify-content:center;gap:8px;margin-top:10px">
      <?php for ($i = 1; $i <= $pages; $i++) echo '<a class="btn ' . ($i === $p ? '' : 'o') . ' s" href="messages.php?f=' . $f . '&p=' . $i . '">' . $i . '</a>'; ?>
    </div>
  <?php endif; ?>

</div>

<?php admin_foot();