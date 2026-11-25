<?php
require __DIR__ . '/inc/layout.php'; require_admin();
$ICONS = ['heart' => 'Heartbeat', 'drag' => 'Drag cursor', 'map' => 'Globe / map', 'merge' => 'Merge', 'bot' => 'Chatbot', 'dash' => 'Dashboard bars', 'cloud' => 'Cloud', 'ball' => 'Globe lines (game)', 'gh' => 'Code / GitHub', 'pin' => 'Location pin'];
$SKICONS = ['api' => 'API / code', 'db' => 'Database', 'dash' => 'Dashboard bars', 'bot' => 'Chatbot', 'shield' => 'Shield / validation', 'resp' => 'Phone / responsive', 'doc' => 'Document', 'map' => 'Globe', 'spark' => 'Sparkle / automation', 'cloud' => 'Cloud', 'heart' => 'Heartbeat', 'drag' => 'Drag cursor', 'merge' => 'Merge', 'gh' => 'Code', 'ball' => 'Globe lines', 'pin' => 'Location pin'];
// f: k=column, l=label, t=type (text|textarea|select|num|url|image|logos|logo1), max, req, h=hint, o=options, w=show only when [field=>[values]]
$MODS = [
 'projects' => ['label' => 'Project', 'plural' => 'Projects', 'table' => 'projects', 'help' => 'Shown in the scrolling “Selected work” row and on the “View all work” page.',
   'f' => [
     ['k' => 'title', 'l' => 'Title', 't' => 'text', 'max' => 160, 'req' => 1], ['k' => 'icon', 'l' => 'Icon', 't' => 'select', 'o' => $ICONS],
     ['k' => 'cats', 'l' => 'Categories', 't' => 'text', 'max' => 120, 'req' => 1, 'h' => 'Space separated, e.g. “web data ai java mobile”. These become the filter buttons on the projects page.'],
     ['k' => 'short_desc', 'l' => 'Short description', 't' => 'text', 'max' => 300, 'req' => 1, 'h' => 'One line shown on the scrolling card.'],
     ['k' => 'long_desc', 'l' => 'Detailed description', 't' => 'textarea', 'max' => 2000, 'h' => 'Shown on the “View all work” page.'],
     ['k' => 'tags', 'l' => 'Tags', 't' => 'text', 'max' => 300, 'h' => 'Comma separated, e.g. “Java, Spring Boot, MySQL”.']],
   'cols' => ['title' => 'Title', 'cats' => 'Categories']],
 'skills' => ['label' => 'Skill', 'plural' => 'Skills', 'table' => 'skills', 'group' => 'kind', 'help' => 'Three kinds: big progress cards, the scrolling logo row, and the scrolling icon row. Use the arrows to reorder within each kind.',
   'f' => [
     ['k' => 'kind', 'l' => 'Where should it appear?', 't' => 'select', 'o' => ['top' => 'Top skill card (progress ring with logos)', 'logo' => 'Technology logo (first scrolling row)', 'icon' => 'Capability icon (second scrolling row)'], 'req' => 1],
     ['k' => 'name', 'l' => 'Name', 't' => 'text', 'max' => 80, 'req' => 1],
     ['k' => 'percent', 'l' => 'Skill level (0–100)', 't' => 'num', 'w' => ['kind' => ['top']]],
     ['k' => 'logos', 'l' => 'Logos inside the card', 't' => 'logos', 'max' => 3, 'h' => 'Pick up to 3.', 'w' => ['kind' => ['top']]],
     ['k' => 'logo1', 'l' => 'Logo', 't' => 'logo1', 'virtual' => 1, 'h' => 'Choose from the library, or upload your own below.', 'w' => ['kind' => ['logo']]],
     ['k' => 'image', 'l' => 'Custom logo image (optional)', 't' => 'image', 'prefix' => 'logo', 'h' => 'PNG/JPG/WebP, square, max 4 MB. Overrides the library logo.', 'w' => ['kind' => ['logo']]],
     ['k' => 'icon', 'l' => 'Icon', 't' => 'select', 'o' => $SKICONS, 'w' => ['kind' => ['icon']]]],
   'cols' => ['kind' => 'Type', 'name' => 'Name', 'percent' => 'Level'],
   'finish' => function (array $d): array { if ($d['kind'] === 'logo') $d['logos'] = $d['logo1']; unset($d['logo1']); if ($d['kind'] !== 'top') $d['percent'] = '0'; return $d; }],
 'certificates' => ['label' => 'Certificate', 'plural' => 'Certificates', 'table' => 'certificates', 'help' => 'Shown in the Certifications section (latest six) and in full on the “View all certifications” page.',
   'f' => [
     ['k' => 'title', 'l' => 'Certificate name', 't' => 'text', 'max' => 180, 'req' => 1], ['k' => 'issuer', 'l' => 'Issued by', 't' => 'text', 'max' => 160, 'h' => 'e.g. Coursera, Udemy, Oracle, NPTEL'],
     ['k' => 'issued_on', 'l' => 'Date / year', 't' => 'text', 'max' => 60, 'h' => 'e.g. March 2024'], ['k' => 'credential_id', 'l' => 'Credential ID', 't' => 'text', 'max' => 120],
     ['k' => 'credential_url', 'l' => 'Verification link', 't' => 'url', 'max' => 300, 'h' => 'Optional. Must start with https://'],
     ['k' => 'description', 'l' => 'What it covers', 't' => 'textarea', 'max' => 600],
     ['k' => 'image', 'l' => 'Certificate image', 't' => 'image', 'prefix' => 'cert', 'h' => 'Optional photo/scan (JPG, PNG or WebP, max 4 MB).']],
   'cols' => ['image' => '', 'title' => 'Certificate', 'issuer' => 'Issued by', 'issued_on' => 'Date']],
 'education' => ['label' => 'Education entry', 'plural' => 'Education', 'table' => 'education', 'help' => 'Shown in the Education section.',
   'f' => [
     ['k' => 'title', 'l' => 'Degree / course', 't' => 'text', 'max' => 160, 'req' => 1], ['k' => 'icon', 'l' => 'Icon', 't' => 'select', 'o' => ['cap' => 'Graduation cap', 'book' => 'Book', 'cert' => 'Certificate']],
     ['k' => 'period', 'l' => 'Years', 't' => 'text', 'max' => 60, 'h' => 'e.g. 2019 – 2023'], ['k' => 'institute', 'l' => 'School / university', 't' => 'text', 'max' => 160],
     ['k' => 'description', 'l' => 'Details', 't' => 'textarea', 'max' => 400]],
   'cols' => ['title' => 'Degree / course', 'period' => 'Years', 'institute' => 'Institute']],
 'experience' => ['label' => 'Journey / work entry', 'plural' => 'Journey / work', 'table' => 'experience', 'help' => 'Shown on the timeline in the Journey section.',
   'f' => [
     ['k' => 'title', 'l' => 'Role / milestone', 't' => 'text', 'max' => 160, 'req' => 1], ['k' => 'period', 'l' => 'Period label', 't' => 'text', 'max' => 60, 'h' => 'e.g. Present, 2022 – 2024, Ongoing'],
     ['k' => 'description', 'l' => 'Description', 't' => 'textarea', 'max' => 600]],
   'cols' => ['title' => 'Title', 'period' => 'Period']],
];
$m = $_GET['m'] ?? 'projects'; if (!isset($MODS[$m])) $m = 'projects';
$M = $MODS[$m]; $T = $M['table']; $G = $M['group'] ?? null; $pdo = db();
$act = $_GET['a'] ?? 'list'; $id = (int)($_GET['id'] ?? 0); $errs = []; $row = [];

function save_image(string $field, string $prefix, array &$errs): ?string {
  if (empty($_FILES[$field]['name'])) return null;
  $f = $_FILES[$field];
  if ($f['error'] !== UPLOAD_ERR_OK) { $errs[] = 'Image upload failed (the file may be too large for your server).'; return null; }
  $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
  $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
  if ($f['size'] > 4 * 1024 * 1024) { $errs[] = 'Image is larger than 4 MB.'; return null; }
  if (!isset($ext[$mime]) || !@getimagesize($f['tmp_name'])) { $errs[] = 'Image must be a JPG, PNG or WebP file.'; return null; }
  $name = 'uploads/' . $prefix . '_' . bin2hex(random_bytes(6)) . '.' . $ext[$mime];
  if (!move_uploaded_file($f['tmp_name'], __DIR__ . '/../' . $name)) { $errs[] = 'Could not save the image. Make sure the uploads folder is writable.'; return null; }
  return $name;
}
function drop_file(string $p): void { if (safe_upload($p)) @unlink(__DIR__ . '/../' . $p); }
function field_active(array $f, array $data): bool { if (empty($f['w'])) return true; foreach ($f['w'] as $k => $vals) if (!in_array($data[$k] ?? '', $vals, true)) return false; return true; }
function renumber(PDO $pdo, string $T): void { $ids = $pdo->query("SELECT id FROM $T ORDER BY sort_order, id")->fetchAll(PDO::FETCH_COLUMN); foreach ($ids as $i => $x) $pdo->prepare("UPDATE $T SET sort_order = ? WHERE id = ?")->execute([$i + 1, $x]); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check(); $do = $_POST['do'] ?? ''; $pid = (int)($_POST['id'] ?? 0);
  if ($do === 'save') {
    $id = $pid; $data = []; $old = [];
    if ($id) { $s = $pdo->prepare("SELECT * FROM $T WHERE id = ?"); $s->execute([$id]); $old = $s->fetch() ?: []; }
    foreach ($M['f'] as $f) {
      $k = $f['k']; $t = $f['t']; if ($t === 'image') continue;
      $raw = $_POST[$k] ?? '';
      if ($t === 'logos') $v = implode(',', logos_clean(is_array($raw) ? $raw : [], $f['max'] ?? 6));
      elseif ($t === 'logo1') $v = implode(',', logos_clean([is_array($raw) ? '' : $raw], 1));
      elseif ($t === 'num') $v = (string)max(0, min(100, (int)$raw));
      else {
        $v = trim(is_array($raw) ? '' : (string)$raw); $v = mb_substr($v, 0, $f['max'] ?? 300);
        if ($k === 'cats') $v = trim(preg_replace('/\s+/', ' ', preg_replace('/[^a-z0-9 ]/', '', mb_strtolower($v))));
        if ($t === 'select' && !isset($f['o'][$v])) $v = (string)array_key_first($f['o']);
        if ($t === 'url' && $v !== '' && !safe_url($v)) { $errs[] = $f['l'] . ' must start with http:// or https://'; $v = ''; }
      }
      $data[$k] = $v;
    }
    foreach ($M['f'] as $f) if ($f['t'] !== 'image' && !field_active($f, $data)) $data[$f['k']] = $f['t'] === 'num' ? '0' : '';   // clear fields that don't apply to this type
    foreach ($M['f'] as $f) if (!empty($f['req']) && field_active($f, $data) && ($data[$f['k']] ?? '') === '') $errs[] = $f['l'] . ' is required.';
    foreach ($M['f'] as $f) if ($f['t'] === 'image') {
      $k = $f['k']; $cur = $old[$k] ?? '';
      if (!field_active($f, $data)) { $data[$k] = $cur; continue; }
      $new = save_image($k, $f['prefix'] ?? 'img', $errs);
      if ($new) { if ($cur) drop_file($cur); $data[$k] = $new; }
      elseif (!empty($_POST['rm_' . $k]) && $cur) { drop_file($cur); $data[$k] = ''; }
      else $data[$k] = $cur;
    }
    if (isset($M['finish'])) $data = $M['finish']($data);
    $vis = isset($_POST['is_visible']) ? 1 : 0; $row = $data + ['is_visible' => $vis];
    if (!$errs) {
      if ($id) { $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($data))); $pdo->prepare("UPDATE $T SET $set, is_visible = ? WHERE id = ?")->execute([...array_values($data), $vis, $id]); }
      else {
        $ord = (int)$pdo->query("SELECT COALESCE(MAX(sort_order),0)+1 FROM $T")->fetchColumn();
        $pdo->prepare("INSERT INTO $T (" . implode(', ', array_keys($data)) . ", sort_order, is_visible) VALUES (" . implode(',', array_fill(0, count($data) + 2, '?')) . ')')->execute([...array_values($data), $ord, $vis]);
      }
      flash($M['label'] . ' saved. It is now live on your website.'); go('manage.php?m=' . $m);
    }
    $act = 'edit'; flash(implode(' ', $errs), 'err'); $errs = [];
  } elseif ($do === 'delete' && $pid) {
    $s = $pdo->prepare("SELECT * FROM $T WHERE id = ?"); $s->execute([$pid]); if ($r = $s->fetch()) foreach ($M['f'] as $f) if ($f['t'] === 'image' && !empty($r[$f['k']])) drop_file($r[$f['k']]);
    $pdo->prepare("DELETE FROM $T WHERE id = ?")->execute([$pid]); flash('Deleted.'); go('manage.php?m=' . $m);
  } elseif ($do === 'toggle' && $pid) { $pdo->prepare("UPDATE $T SET is_visible = 1 - is_visible WHERE id = ?")->execute([$pid]); go('manage.php?m=' . $m);
  } elseif ($do === 'move' && $pid) {
    renumber($pdo, $T);
    $s = $pdo->prepare("SELECT id, sort_order" . ($G ? ", $G" : '') . " FROM $T WHERE id = ?"); $s->execute([$pid]); $me = $s->fetch();
    if ($me) {
      $q = "SELECT id, sort_order FROM $T" . ($G ? " WHERE $G = ?" : '') . " ORDER BY sort_order, id"; $st = $pdo->prepare($q); $st->execute($G ? [$me[$G]] : []); $grp = $st->fetchAll();
      $ids = array_column($grp, 'id'); $ords = array_column($grp, 'sort_order'); $i = array_search($pid, $ids); $j = ($_POST['dir'] ?? '') === 'up' ? $i - 1 : $i + 1;
      if (isset($ids[$j])) { [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]]; foreach ($ids as $n => $x) $pdo->prepare("UPDATE $T SET sort_order = ? WHERE id = ?")->execute([$ords[$n], $x]); }
    }
    go('manage.php?m=' . $m);
  }
}
if ($act === 'edit' && $id && !$row) { $s = $pdo->prepare("SELECT * FROM $T WHERE id = ?"); $s->execute([$id]); $row = $s->fetch() ?: []; if (!$row) go('manage.php?m=' . $m); }
admin_head($M['plural'], $m);
if ($act === 'edit'):
  $isNew = !$id; $val = fn($k, $d = '') => e($row[$k] ?? $d);
  $sel = $row['kind'] ?? 'top'; $row['logo1'] = ($row['kind'] ?? '') === 'logo' ? ($row['logos'] ?? '') : '';
?>
<h1><?= $isNew ? 'Add' : 'Edit' ?> <?= e(mb_strtolower($M['label'])) ?></h1><p class="sub"><a href="manage.php?m=<?= $m ?>">← Back to list</a></p>
<div class="card"><form method="post" enctype="multipart/form-data" id="ef"><?= csrf_field() ?><input type="hidden" name="do" value="save"><input type="hidden" name="id" value="<?= (int)$id ?>">
<?php foreach ($M['f'] as $f): $k = $f['k']; $t = $f['t']; ?>
<div class="wh"<?= !empty($f['w']) ? " data-when='" . e(json_encode($f['w'])) . "'" : '' ?>>
  <label><?= e($f['l']) ?><?= !empty($f['req']) ? ' *' : '' ?> <?php if (!empty($f['h'])) echo '<span class="hint">· ' . e($f['h']) . '</span>'; ?></label>
  <?php if ($t === 'select'): ?><select name="<?= $k ?>"><?php foreach ($f['o'] as $ov => $ol) echo '<option value="' . e($ov) . '"' . (($row[$k] ?? '') === (string)$ov ? ' selected' : '') . '>' . e($ol) . '</option>'; ?></select>
  <?php elseif ($t === 'textarea'): ?><textarea name="<?= $k ?>" maxlength="<?= (int)$f['max'] ?>"><?= $val($k) ?></textarea>
  <?php elseif ($t === 'num'): ?><input type="number" min="0" max="100" name="<?= $k ?>" value="<?= $val($k, '80') ?>">
  <?php elseif ($t === 'logos'): $chk = logos_clean($row[$k] ?? '', 6); ?><div class="lg-grid"><?php foreach (logo_list() as $sl => $lb) echo '<label title="' . e($lb) . '"><input type="checkbox" name="' . $k . '[]" value="' . e($sl) . '"' . (in_array($sl, $chk, true) ? ' checked' : '') . '><img src="../assets/logos/' . e($sl) . '.png" alt="" loading="lazy">' . e($lb) . '</label>'; ?></div>
  <?php elseif ($t === 'logo1'): ?><select name="<?= $k ?>"><option value="">— choose a logo —</option><?php foreach (logo_list() as $sl => $lb) echo '<option value="' . e($sl) . '"' . (($row['logo1'] ?? '') === $sl ? ' selected' : '') . '>' . e($lb) . '</option>'; ?></select>
  <?php elseif ($t === 'image'): if (!empty($row[$k]) && safe_upload($row[$k])) echo '<p><img class="thumb" src="../' . e($row[$k]) . '" alt=""> <label style="display:inline"><input type="checkbox" name="rm_' . $k . '" value="1"> remove</label></p>'; ?><input type="file" name="<?= $k ?>" accept="image/jpeg,image/png,image/webp">
  <?php else: ?><input type="<?= $t === 'url' ? 'url' : 'text' ?>" name="<?= $k ?>" maxlength="<?= (int)($f['max'] ?? 300) ?>" value="<?= $val($k) ?>"><?php endif; ?>
</div>
<?php endforeach; ?>
<label><input type="checkbox" name="is_visible" value="1" <?= ($isNew || !empty($row['is_visible'])) ? 'checked' : '' ?>> Show on website</label>
<p><button>Save</button> <a class="btn o" href="manage.php?m=<?= $m ?>">Cancel</a></p></form></div>
<script>(function(){var f=document.getElementById('ef');function ap(){f.querySelectorAll('[data-when]').forEach(function(w){var c=JSON.parse(w.dataset.when),ok=true;for(var k in c){var el=f.elements[k];if(c[k].indexOf(el?el.value:'')<0)ok=false}w.hidden=!ok})}f.addEventListener('change',ap);ap()})();</script>
<?php else:
  $order = $G ? "FIELD($G,'top','logo','icon'), sort_order, id" : 'sort_order, id';
  $rows = $pdo->query("SELECT * FROM $T ORDER BY $order")->fetchAll();
  $optOf = []; foreach ($M['f'] as $f) if (($f['t'] ?? '') === 'select') $optOf[$f['k']] = $f['o'];
?>
<h1><?= e($M['plural']) ?></h1><p class="sub"><?= e($M['help']) ?></p>
<p><a class="btn" href="manage.php?m=<?= $m ?>&a=edit">+ Add <?= e(mb_strtolower($M['label'])) ?></a></p>
<div class="card tw"><?php if (!$rows) echo '<p class="sub">Nothing here yet.</p>'; else { ?><table><tr><th>Order</th><?php foreach ($M['cols'] as $c) echo '<th>' . e($c) . '</th>'; ?><th>Status</th><th>Actions</th></tr>
<?php foreach ($rows as $r): ?><tr><td><form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="do" value="move"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="o s" name="dir" value="up" title="Move up">▲</button> <button class="o s" name="dir" value="down" title="Move down">▼</button></form></td>
  <?php foreach ($M['cols'] as $k => $c) {
    if ($k === 'image') echo '<td>' . (safe_upload($r['image'] ?? '') ? '<img class="thumb" src="../' . e($r['image']) . '" alt="">' : '') . '</td>';
    elseif ($k === 'percent') echo '<td>' . ($r['kind'] === 'top' ? (int)$r['percent'] . '%' : '—') . '</td>';
    else echo '<td>' . e(isset($optOf[$k]) ? (explode(' (', $optOf[$k][$r[$k]] ?? $r[$k])[0]) : $r[$k]) . '</td>';
  } ?>
  <td><form method="post" class="inl"><?= csrf_field() ?><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="o s"><span class="tag <?= $r['is_visible'] ? 'on' : '' ?>"><?= $r['is_visible'] ? 'Visible' : 'Hidden' ?></span></button></form></td>
  <td><div class="acts"><a class="btn o s" href="manage.php?m=<?= $m ?>&a=edit&id=<?= $r['id'] ?>">Edit</a>
  <form method="post" class="inl" onsubmit="return confirm('Delete this permanently?')"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="d s">Delete</button></form></div></td></tr>
<?php endforeach; ?></table><?php } ?></div>
<?php endif; admin_foot();
