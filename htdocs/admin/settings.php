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

<style>
  /* Force full width */
  body > main, body > .main, body > .content, body > .wrapper, body > .container, body > .admin-content, .admin-main, main {
    max-width: 100% !important; width: 100% !important; flex: 1 1 100% !important; margin: 0 !important; padding-right: 24px !important; box-sizing: border-box !important;
  }
  
  .settings-wrap { width: 100%; display: flex; flex-direction: column; gap: 20px; padding-bottom: 80px; }
  
  /* Stack cards vertically, one per row */
  .settings-stack {
    display: flex;
    flex-direction: column;
    gap: 20px;
    width: 100%;
  }
  
  .settings-card {
    width: 100%;
    margin: 0 !important;
    box-sizing: border-box;
  }

  /* Grid layout for fields inside the cards */
  .card-fields-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
    gap: 20px;
  }
  
  /* Force wide fields to span full width */
  .field-full { grid-column: 1 / -1; }

  /* Sticky Save Bar */
  .sticky-save {
    position: fixed;
    bottom: 0; left: 0; right: 0;
    background: rgba(18, 18, 26, 0.85);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-top: 1px solid var(--border, rgba(255,255,255,0.08));
    padding: 16px 32px;
    display: flex;
    justify-content: flex-end;
    align-items: center;
    z-index: 999;
    box-shadow: 0 -4px 20px rgba(0,0,0,0.2);
  }
  .sticky-save button {
    padding: 12px 32px;
    font-size: 15px;
    box-shadow: 0 4px 12px rgba(127,127,127,0.3);
  }

  /* Grouping stats inside the Hero card */
  .stat-group {
    display: grid;
    grid-template-columns: 80px 60px 1fr;
    gap: 10px;
    align-items: center;
    background: rgba(127,127,127,0.04);
    padding: 12px;
    border-radius: 8px;
    border: 1px solid var(--border, rgba(255,255,255,0.04));
  }
  .stat-group input { margin: 0 !important; }
  .stat-group label { font-size: 12px; margin-bottom: 4px !important; display: block; color: var(--muted, #8a8a95); }
</style>

<div class="settings-wrap">
  
  <!-- Header -->
  <div style="display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:12px">
    <div>
      <h1 style="margin:0">Site settings</h1>
      <p class="sub" style="margin:6px 0 0">Edit the text, photo and contact details shown on your website.</p>
    </div>
  </div>

  <form method="post" enctype="multipart/form-data">
    <?= csrf_field() ?>
    
    <div class="settings-stack">
      
      <!-- Profile Photo Card -->
      <div class="card settings-card">
        <h2 style="margin:0 0 16px 0">Profile photo</h2>
        <div style="display:flex;gap:32px;align-items:flex-start;flex-wrap:wrap">
          <?php if ($S['photo']): ?>
            <div style="flex-shrink:0">
              <img class="pv" src="../<?= e($S['photo']) ?>" alt="Current photo" style="width:140px;height:140px;object-fit:cover;border-radius:16px;border:1px solid var(--border,rgba(255,255,255,0.1));box-shadow: 0 8px 24px rgba(0,0,0,0.3)">
            </div>
          <?php endif; ?>
          <div style="flex:1;min-width:250px;max-width:600px">
            <?php if (!$S['photo']) echo '<p class="sub" style="margin:0 0 16px 0">No photo yet. The website shows a demo avatar until you upload one.</p>'; ?>
            <label style="margin-top:0">Upload new photo <span class="hint">· JPG, PNG or WebP, max 3 MB</span></label>
            <input type="file" name="photo_file" accept="image/jpeg,image/png,image/webp" style="width:100%">
            <?php if ($S['photo']): ?>
              <label style="margin-top:16px"><input type="checkbox" name="photo_remove" value="1"> Remove current photo</label>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Loop through Settings Groups -->
      <?php foreach ($G as $title => $fields): ?>
        <div class="card settings-card">
          <h2 style="margin:0 0 20px 0"><?= e($title) ?></h2>
          
          <?php if ($title === 'First slide (hero)'): ?>
            
            <div class="card-fields-grid">
              <!-- Standard fields -->
              <?php foreach (array_slice($fields, 0, 5) as $f): [$k, $lab, $type, $max] = $f; ?>
                <div class="<?= $type === 'ta' ? 'field-full' : '' ?>">
                  <label><?= e($lab) ?> <?php if (!empty($f[4])) echo '<span class="hint">· ' . e($f[4]) . '</span>'; ?></label>
                  <?php if ($type === 'ta'): ?><textarea name="<?= $k ?>" maxlength="<?= $max ?>" style="min-height:90px"><?= e($S[$k]) ?></textarea>
                  <?php else: ?><input type="text" name="<?= $k ?>" maxlength="<?= $max ?>" value="<?= e($S[$k]) ?>"><?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>

            <!-- Custom grouped layout for Stats -->
            <div style="margin-top:24px">
              <label style="margin-bottom:12px;display:block;font-size:15px;font-weight:600">Hero Stats</label>
              <div class="card-fields-grid">
                <?php foreach ([1, 2, 3] as $num): ?>
                  <div class="stat-group">
                    <div>
                      <label>Number</label>
                      <input type="text" name="s<?=$num?>_n" maxlength="6" value="<?= e($S["s{$num}_n"]) ?>">
                    </div>
                    <div>
                      <label>Suffix</label>
                      <input type="text" name="s<?=$num?>_s" maxlength="3" value="<?= e($S["s{$num}_s"]) ?>">
                    </div>
                    <div>
                      <label>Label</label>
                      <input type="text" name="s<?=$num?>_l" maxlength="40" value="<?= e($S["s{$num}_l"]) ?>">
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </div>

          <?php else: ?>
            
            <!-- Standard loop for other cards -->
            <div class="card-fields-grid">
              <?php foreach ($fields as $f): [$k, $lab, $type, $max] = $f; ?>
                <div class="<?= in_array($type, ['ta', 'logos']) ? 'field-full' : '' ?>">
                  <label><?= e($lab) ?> <?php if (!empty($f[4])) echo '<span class="hint">· ' . e($f[4]) . '</span>'; ?></label>
                  
                  <?php if ($type === 'logos'): $chk = logos_clean($S[$k], $max); ?>
                    <div class="lg-grid">
                      <?php foreach (logo_list() as $sl => $lb) echo '<label title="' . e($lb) . '"><input type="checkbox" name="' . $k . '[]" value="' . e($sl) . '"' . (in_array($sl, $chk, true) ? ' checked' : '') . '><img src="../assets/logos/' . e($sl) . '.png" alt="" loading="lazy">' . e($lb) . '</label>'; ?>
                    </div>
                  <?php elseif ($type === 'check'): ?>
                    <input type="hidden" name="<?= $k ?>" value="0">
                    <label style="font-weight:500;margin-top:8px;display:block"><input type="checkbox" name="<?= $k ?>" value="1" <?= $S[$k] === '1' ? 'checked' : '' ?>> Yes, show it</label>
                  <?php elseif ($type === 'ta'): ?>
                    <textarea name="<?= $k ?>" maxlength="<?= $max ?>" style="min-height:90px"><?= e($S[$k]) ?></textarea>
                  <?php else: ?>
                    <input type="<?= $type === 'email' ? 'email' : 'text' ?>" name="<?= $k ?>" maxlength="<?= $max ?>" value="<?= e($S[$k]) ?>">
                  <?php endif; ?>
                </div>
              <?php endforeach; ?>
            </div>

          <?php endif; ?>
          
        </div>
      <?php endforeach; ?>

    </div>

    <!-- Sticky Save Bar -->
    <div class="sticky-save">
      <button>Save all settings</button>
    </div>
  </form>
  
</div>

<?php admin_foot();