<?php
require __DIR__ . '/inc/layout.php'; require_admin();
$pdo = db(); $S = get_settings();
// [key, label, type, maxlen, hint]
$G = [
 'Brand & footer' => [['site_title', 'Browser tab title', 'text', 120], ['brand_name', 'Name (top-left)', 'text', 40], ['brand_initials', 'Initials in the logo', 'text', 3], ['footer_text', 'Footer text', 'text', 160], ['show_counter', 'Show the visitor counter in the footer', 'check', 1]],
 'First slide (hero)' => [['hero_badge', 'Small badge text', 'text', 60], ['hero_title_1', 'Headline – plain part', 'text', 60], ['hero_title_2', 'Headline – coloured part', 'text', 60], ['hero_lead', 'Intro paragraph', 'ta', 400],
   ['hero_roles', 'Typing roles', 'ta', 400, 'One per line. They type out one after another.'],
   ['s1_n', 'Stat 1 – number', 'num', 6], ['s1_s', 'Stat 1 – suffix', 'text', 3, 'e.g. + or %'], ['s1_l', 'Stat 1 – label', 'text', 40],
   ['s2_n', 'Stat 2 – number', 'num', 6], ['s2_s', 'Stat 2 – suffix', 'text', 3], ['s2_l', 'Stat 2 – label', 'text', 40],
   ['s3_n', 'Stat 3 – number', 'num', 6], ['s3_s', 'Stat 3 – suffix', 'text', 3], ['s3_l', 'Stat 3 – label', 'text', 40]],
 'About' => [['about_sub', 'Sub heading', 'text', 160], ['about_p1', 'Paragraph 1', 'ta', 500], ['about_p2', 'Paragraph 2', 'ta', 500], ['about_checks', 'What I bring (checklist)', 'ta', 600, 'One item per line.']],
 'Education section' => [['edu_sub', 'Sub heading', 'text', 160]],
 'Certificates section' => [['cert_sub', 'Sub heading', 'text', 160]],
 'Tech stack card (first slide)' => [['explore_items', '“Now exploring” chips', 'ta', 300, 'One per line. You can start a line with an emoji.'], ['orbit_outer', 'Outer orbit logos', 'logos', 4, 'Up to 4 logos circling in the card.'], ['orbit_inner', 'Inner orbit logos', 'logos', 3, 'Up to 3 logos.']],
 'Contact & map' => [['email', 'Public email', 'email', 160], ['notify_email', 'Send contact messages to', 'email', 160, 'Every message from your contact form is emailed here and also saved in Messages.'], ['phone', 'Mobile number', 'text', 40],
   ['youtube', 'YouTube link', 'url', 250], ['instagram', 'Instagram link', 'url', 250], ['github', 'GitHub link', 'url', 250], ['linkedin', 'LinkedIn link', 'url', 250],
   ['location_text', 'Location text', 'text', 120], ['map_lat', 'Map latitude', 'geo', 12, 'Find on Google Maps: right-click your place → click the numbers. Leave both empty to hide the map.'], ['map_lng', 'Map longitude', 'geo', 12]],
];
$errs = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  csrf_check(); $new = [];
  foreach ($G as $fields) foreach ($fields as $f) {
    [$k, $lab, $type, $max] = $f;
    if ($type === 'logos') { $new[$k] = implode(',', logos_clean(is_array($_POST[$k] ?? null) ? $_POST[$k] : [], $max)); continue; }
    if ($type === 'check') { $new[$k] = (($_POST[$k] ?? '0') === '1') ? '1' : '0'; continue; }
    if (!array_key_exists($k, $_POST)) { $new[$k] = $S[$k]; continue; } $v = trim((string)$_POST[$k]);
    if ($type === 'ta') $v = trim(str_replace("\r", '', $v)); $v = mb_substr($v, 0, $max);
    if ($type === 'url' && $v !== '' && !safe_url($v)) { $errs[] = "$lab must start with http:// or https://"; $v = ''; }
    if ($type === 'email' && $v !== '' && !filter_var($v, FILTER_VALIDATE_EMAIL)) { $errs[] = "$lab is not a valid email."; $v = $S[$k]; }
    if ($type === 'num' && !preg_match('/^\d{1,6}$/', $v)) $v = '0';
    if ($type === 'geo' && $v !== '' && !is_numeric($v)) { $errs[] = "$lab must be a number."; $v = ''; }
    $new[$k] = $v;
  }
  $photo = $S['photo'];
  if (!empty($_POST['photo_remove']) && $photo) { @unlink(__DIR__ . '/../' . $photo); $photo = ''; }
  if (!empty($_FILES['photo_file']['name']) && $_FILES['photo_file']['error'] === UPLOAD_ERR_OK) {
    $f = $_FILES['photo_file']; $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if ($f['size'] > 3 * 1024 * 1024) $errs[] = 'Photo is larger than 3 MB.';
    elseif (!isset($ext[$mime]) || !@getimagesize($f['tmp_name'])) $errs[] = 'Photo must be a JPG, PNG or WebP image.';
    else {
      $name = 'uploads/photo_' . bin2hex(random_bytes(6)) . '.' . $ext[$mime];
      if (move_uploaded_file($f['tmp_name'], __DIR__ . '/../' . $name)) { if ($photo) @unlink(__DIR__ . '/../' . $photo); $photo = $name; } else $errs[] = 'Could not save the photo. Check that the uploads folder is writable.';
    }
  } elseif (!empty($_FILES['photo_file']['name']) && $_FILES['photo_file']['error'] !== UPLOAD_ERR_OK) $errs[] = 'Photo upload failed (file too large for the server?).';
  $new['photo'] = $photo;
  $st = $pdo->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)');
  foreach ($new as $k => $v) $st->execute([$k, $v]);
  if (!$errs) { flash('Settings saved. Your website is updated.'); go('settings.php'); }
  $S = $new + $S; flash(implode(' ', $errs), 'err');
}
admin_head('Site settings', 'settings');
?>
<h1>Site settings</h1><p class="sub">Edit the text, photo and contact details shown on your website.</p>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
<div class="card"><h2>Profile photo</h2><?php if ($S['photo']) echo '<p><img class="pv" src="../' . e($S['photo']) . '" alt="Current photo"></p>'; else echo '<p class="sub">No photo yet. The website shows a demo avatar until you upload one.</p>'; ?>
<label>Upload new photo <span class="hint">· JPG, PNG or WebP, max 3 MB, square works best</span></label><input type="file" name="photo_file" accept="image/jpeg,image/png,image/webp">
<?php if ($S['photo']) echo '<label><input type="checkbox" name="photo_remove" value="1"> Remove current photo</label>'; ?></div>
<?php foreach ($G as $title => $fields): ?><div class="card"><h2><?= e($title) ?></h2><div class="<?= $title === 'First slide (hero)' ? '' : '' ?>">
<?php foreach ($fields as $f): [$k, $lab, $type, $max] = $f; ?>
<label><?= e($lab) ?> <?php if (!empty($f[4])) echo '<span class="hint">· ' . e($f[4]) . '</span>'; ?></label>
<?php if ($type === 'logos'): $chk = logos_clean($S[$k], $max); ?><div class="lg-grid"><?php foreach (logo_list() as $sl => $lb) echo '<label title="' . e($lb) . '"><input type="checkbox" name="' . $k . '[]" value="' . e($sl) . '"' . (in_array($sl, $chk, true) ? ' checked' : '') . '><img src="../assets/logos/' . e($sl) . '.png" alt="" loading="lazy">' . e($lb) . '</label>'; ?></div>
<?php elseif ($type === 'check'): ?><input type="hidden" name="<?= $k ?>" value="0"><label style="font-weight:500"><input type="checkbox" name="<?= $k ?>" value="1" <?= $S[$k] === '1' ? 'checked' : '' ?>> Yes, show it</label>
<?php elseif ($type === 'ta'): ?><textarea name="<?= $k ?>" maxlength="<?= $max ?>"><?= e($S[$k]) ?></textarea>
<?php else: ?><input type="<?= $type === 'email' ? 'email' : 'text' ?>" name="<?= $k ?>" maxlength="<?= $max ?>" value="<?= e($S[$k]) ?>"><?php endif; endforeach; ?></div></div>
<?php endforeach; ?>
<p><button>Save all settings</button></p></form>
<?php admin_foot();