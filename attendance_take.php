<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('attendance');
$id = (int)get('id');
$s = row('SELECT * FROM att_sessions WHERE id = ?', [$id]);
if (!$s) redirect('attendance.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $marks = (array)($_POST['st'] ?? []);
    $notes = (array)($_POST['note'] ?? []);
    $members = q("SELECT id FROM users WHERE status = 'active'")->fetchAll(PDO::FETCH_COLUMN);
    $st = db()->prepare('INSERT INTO attendance (session_id, user_id, status, note, marked_by) VALUES (?,?,?,?,?)
        ON DUPLICATE KEY UPDATE status = VALUES(status), note = VALUES(note), marked_by = VALUES(marked_by), marked_at = NOW()');
    $absent = [];
    foreach ($members as $mid) {
        $status = $marks[$mid] ?? 'absent';
        if (!array_key_exists($status, ATT_STATUS)) $status = 'absent';
        $st->execute([$id, $mid, $status, trim((string)($notes[$mid] ?? '')) ?: null, $u['id']]);
        if ($status === 'absent') $absent[] = $mid;
    }
    if (post('notify_absent') === '1' && $absent) {
        notify($absent, 'Ntitwakubonye: ' . $s['title'], 'Ku wa ' . date_rw($s['session_date']) . '. Niba wari ufite impamvu, yimenyeshe ushinzwe imyitwarire.', 'dashboard.php');
    }
    audit('attendance', "session $id");
    flash('success', 'Ubwitabire bwabitswe. Abatitabiriye: ' . count($absent) . '.');
    redirect('attendance.php');
}

$members = rows("SELECT u.id, u.full_name, u.voice, a.status, a.note FROM users u
    LEFT JOIN attendance a ON a.user_id = u.id AND a.session_id = ? WHERE u.status = 'active'
    ORDER BY FIELD(u.voice, 'Soprano', 'Alto', 'Tenor', 'Bass', ''), u.full_name", [$id]);
$title = 'Gufata ubwitabire';
require __DIR__ . '/includes/header.php';
?>
<form method="post" class="panel">
  <?= csrf_field() ?>
  <div class="panel-head">
    <div><h2><?= e($s['title']) ?></h2><div class="muted"><?= date_rw($s['session_date'], true) ?><?= $s['start_time'] ? ', saa ' . time_short($s['start_time']) : '' ?></div></div>
    <input class="form-control" style="max-width:260px" placeholder="Shakisha izina..." data-filter="#att">
  </div>
  <div class="d-flex gap-2 flex-wrap mb-2">
    <button type="button" class="btn btn-sm btn-outline-success" data-mark-all="present">Bose baje</button>
    <button type="button" class="btn btn-sm btn-outline-danger" data-mark-all="absent">Bose ntibaje</button>
  </div>
  <p class="small-note">Abo udahitiyemo ikintu babarwa nk'abatitabiriye.</p>
  <div id="att">
    <?php $lastVoice = null; foreach ($members as $m):
      if ($m['voice'] !== $lastVoice) { $lastVoice = $m['voice']; echo '<h3 class="mt-3 mb-1 h6 muted">' . e($m['voice'] ?: 'Ijwi ritaramenyekana') . '</h3>'; } ?>
      <div class="att-row" data-row>
        <div class="who"><?= e($m['full_name']) ?></div>
        <div class="att-choices">
          <?php foreach (ATT_STATUS as $k => [$label]): ?>
            <input type="radio" name="st[<?= $m['id'] ?>]" id="s<?= $m['id'] . $k ?>" value="<?= $k ?>" <?= $m['status'] === $k ? 'checked' : '' ?>>
            <label for="s<?= $m['id'] . $k ?>"><?= $label ?></label>
          <?php endforeach; ?>
        </div>
        <input class="form-control form-control-sm" style="max-width:200px" name="note[<?= $m['id'] ?>]" value="<?= e($m['note']) ?>" placeholder="Icyitonderwa">
      </div>
    <?php endforeach; ?>
  </div>
  <div class="sticky-save">
    <span class="small-note" id="att-count"></span>
    <div class="d-flex gap-3 align-items-center">
      <div class="form-check mb-0"><input class="form-check-input" type="checkbox" name="notify_absent" value="1" id="na"><label class="form-check-label" for="na">Menyesha abatitabiriye</label></div>
      <button class="btn btn-primary">Bika ubwitabire</button>
    </div>
  </div>
</form>
<?php require __DIR__ . '/includes/footer.php';
