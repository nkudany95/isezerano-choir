<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('attendance');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'delete') {
        q('DELETE FROM att_sessions WHERE id = ?', [(int)post('id')]);
        audit('session_delete', post('id'));
        flash('success', 'Igikorwa cyasibwe.');
        redirect('attendance.php');
    }
    $type = array_key_exists(post('type'), SESSION_TYPES) ? post('type') : 'repetition';
    $date = post('session_date') ?: date('Y-m-d');
    $titleS = post('title') ?: (SESSION_TYPES[$type] . ' — ' . days_rw()[(int)date('w', strtotime($date))]);
    q('INSERT INTO att_sessions (title, type, session_date, start_time, location, notes, created_by) VALUES (?,?,?,?,?,?,?)',
        [$titleS, $type, $date, post('start_time') ?: null, post('location') ?: null, post('notes') ?: null, $u['id']]);
    $sid = (int)db()->lastInsertId();
    redirect("attendance_take.php?id=$sid");
}

// Suggest today's routine rehearsal
$todayRoutine = null;
foreach (routine() as $r) if ((int)$r['day'] === (int)date('w')) $todayRoutine = $r;
$from = get('from') ?: date('Y-m-d', strtotime('-60 days'));
$to = get('to') ?: date('Y-m-d', strtotime('+30 days'));
$sessions = rows("SELECT s.*, COUNT(a.user_id) marked, SUM(a.status IN ('present','late')) came, SUM(a.status = 'absent') absent
    FROM att_sessions s LEFT JOIN attendance a ON a.session_id = s.id
    WHERE s.session_date BETWEEN ? AND ? GROUP BY s.id ORDER BY s.session_date DESC, s.start_time DESC", [$from, $to]);
$title = 'Ubwitabire';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-8">
    <div class="panel">
      <div class="panel-head">
        <h3>Ibikorwa byanditswe</h3>
        <form class="d-flex gap-2"><input class="form-control" type="date" name="from" value="<?= e($from) ?>"><input class="form-control" type="date" name="to" value="<?= e($to) ?>"><button class="btn btn-outline-secondary">Erekana</button></form>
      </div>
      <?php if (!$sessions): ?><p class="muted">Nta gikorwa cyanditswe muri iki gihe.</p><?php endif; ?>
      <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Itariki</th><th>Igikorwa</th><th class="num-cell">Baje</th><th class="num-cell">Ntibaje</th><th></th></tr></thead>
        <?php foreach ($sessions as $s): ?>
          <tr>
            <td class="text-nowrap"><?= date_rw($s['session_date']) ?><div class="small-note"><?= e(days_rw()[(int)date('w', strtotime($s['session_date']))]) ?> <?= time_short($s['start_time']) ?></div></td>
            <td><?= e($s['title']) ?><div class="small-note"><?= e(SESSION_TYPES[$s['type']] ?? $s['type']) ?><?= $s['location'] ? ', ' . e($s['location']) : '' ?></div></td>
            <td class="num-cell"><?= $s['marked'] ? (int)$s['came'] : '—' ?></td>
            <td class="num-cell"><?= $s['marked'] ? (int)$s['absent'] : '—' ?></td>
            <td class="text-end text-nowrap">
              <a class="btn btn-sm <?= $s['marked'] ? 'btn-outline-primary' : 'btn-primary' ?>" href="attendance_take.php?id=<?= $s['id'] ?>"><?= $s['marked'] ? 'Hindura' : 'Fata ubwitabire' ?></a>
              <form method="post" class="d-inline"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $s['id'] ?>">
                <button class="btn btn-sm btn-link text-danger" data-confirm="Siba iki gikorwa n'ubwitabire bwacyo bwose?"><i class="bi bi-trash"></i></button></form>
            </td>
          </tr>
        <?php endforeach; ?>
      </table>
      </div>
    </div>
  </div>
  <div class="col-lg-4">
    <?php if ($todayRoutine): ?>
    <form method="post" class="panel" style="border-color:var(--orchid)">
      <?= csrf_field() ?>
      <input type="hidden" name="type" value="repetition"><input type="hidden" name="title" value="<?= e($todayRoutine['label']) ?>">
      <input type="hidden" name="session_date" value="<?= date('Y-m-d') ?>"><input type="hidden" name="start_time" value="<?= e($todayRoutine['time']) ?>">
      <h3>Uyu munsi ni imyitozo</h3>
      <p class="muted"><?= e($todayRoutine['label']) ?>, saa <?= e($todayRoutine['time']) ?></p>
      <button class="btn btn-orchid w-100">Tangira gufata ubwitabire</button>
    </form>
    <?php endif; ?>
    <form method="post" class="panel" id="new">
      <?= csrf_field() ?>
      <h3>Igikorwa gishya</h3>
      <div class="mb-3"><label class="form-label">Ubwoko</label><select class="form-select" name="type"><?php foreach (SESSION_TYPES as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="mb-3"><label class="form-label">Izina (si ngombwa)</label><input class="form-control" name="title" placeholder="Urugero: Igitaramo cya Noheli"></div>
      <div class="row g-3 mb-3">
        <div class="col-7"><label class="form-label">Itariki</label><input class="form-control" type="date" name="session_date" value="<?= date('Y-m-d') ?>"></div>
        <div class="col-5"><label class="form-label">Isaha</label><input class="form-control" type="time" name="start_time" value="17:30"></div>
      </div>
      <div class="mb-3"><label class="form-label">Aho bibera</label><input class="form-control" name="location" placeholder="ADEPR Nyarugenge"></div>
      <button class="btn btn-primary w-100">Komeza ufate ubwitabire</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
