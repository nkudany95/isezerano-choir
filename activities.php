<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$admin = can('activities');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $admin) {
    $action = post('action');
    if ($action === 'delete') { q('DELETE FROM activities WHERE id = ?', [(int)post('id')]); flash('success', 'Igikorwa cyasibwe.'); redirect('activities.php'); }
    if ($action === 'report') { q('UPDATE activities SET report = ? WHERE id = ?', [post('report') ?: null, (int)post('id')]); flash('success', 'Raporo y\'igikorwa yabitswe.'); redirect('activities.php?tab=past'); }
    $cat = array_key_exists(post('category'), ACTIVITY_CATS) ? post('category') : 'other';
    if (post('title') === '' || !post('activity_date')) { flash('error', 'Andika izina n\'itariki y\'igikorwa.'); redirect('activities.php'); }
    q('INSERT INTO activities (title, category, description, activity_date, start_time, location, created_by) VALUES (?,?,?,?,?,?,?)',
        [post('title'), $cat, post('description') ?: null, post('activity_date'), post('start_time') ?: null, post('location') ?: null, $u['id']]);
    if (post('notify') === '1') notify_all('Igikorwa gishya: ' . post('title'), date_rw(post('activity_date'), true) . (post('start_time') ? ', saa ' . post('start_time') : '') . (post('location') ? ', ' . post('location') : ''), 'activities.php');
    flash('success', 'Igikorwa cyanditswe.');
    redirect('activities.php');
}

$tab = get('tab') === 'past' ? 'past' : 'upcoming';
$list = $tab === 'past'
    ? rows('SELECT * FROM activities WHERE activity_date < CURDATE() ORDER BY activity_date DESC LIMIT 100')
    : rows('SELECT * FROM activities WHERE activity_date >= CURDATE() ORDER BY activity_date, start_time');
$title = 'Ibikorwa';
require __DIR__ . '/includes/header.php';
?>
<ul class="nav nav-pills mb-3">
  <li class="nav-item"><a class="nav-link <?= $tab === 'upcoming' ? 'active' : '' ?>" href="?tab=upcoming">Biri imbere</a></li>
  <li class="nav-item"><a class="nav-link <?= $tab === 'past' ? 'active' : '' ?>" href="?tab=past">Byabaye</a></li>
</ul>
<div class="row g-3">
  <div class="<?= $admin ? 'col-lg-7' : 'col-12' ?>">
    <div class="panel">
      <?php if ($tab === 'upcoming'): ?>
        <h3>Imyitozo isanzwe</h3>
        <p class="muted"><?= implode(', ', array_map(fn($r) => e(days_rw()[$r['day']]) . ' saa ' . e($r['time']), routine())) ?></p>
        <hr>
      <?php endif; ?>
      <?php if (!$list): ?><p class="muted">Nta bikorwa <?= $tab === 'past' ? 'byabaye byanditswe' : 'biri imbere byanditswe' ?>.</p><?php endif; ?>
      <ul class="list-clean">
      <?php foreach ($list as $a): ?>
        <li>
          <div class="d-flex justify-content-between gap-2 flex-wrap"><b><?= e($a['title']) ?></b><span class="pill pill-orchid"><?= e(ACTIVITY_CATS[$a['category']] ?? $a['category']) ?></span></div>
          <div class="small-note"><?= date_rw($a['activity_date'], true) ?><?= $a['start_time'] ? ', saa ' . time_short($a['start_time']) : '' ?><?= $a['location'] ? ', ' . e($a['location']) : '' ?></div>
          <?php if ($a['description']): ?><div class="ann-body mt-1"><?= e($a['description']) ?></div><?php endif; ?>
          <?php if ($a['report']): ?><div class="mt-2 p-2 rounded" style="background:var(--paper)"><b>Raporo:</b> <span class="ann-body"><?= e($a['report']) ?></span></div><?php endif; ?>
          <?php if ($admin): ?>
            <div class="d-flex gap-2 mt-2 flex-wrap">
              <?php if ($tab === 'past'): ?>
              <form method="post" class="d-flex gap-2 flex-grow-1"><?= csrf_field() ?><input type="hidden" name="action" value="report"><input type="hidden" name="id" value="<?= $a['id'] ?>">
                <input class="form-control form-control-sm" name="report" value="<?= e($a['report']) ?>" placeholder="Uko byagenze, abitabiriye..."><button class="btn btn-sm btn-outline-primary text-nowrap">Bika raporo</button></form>
              <?php endif; ?>
              <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $a['id'] ?>"><button class="btn btn-sm btn-link text-danger" data-confirm="Siba iki gikorwa?">Siba</button></form>
            </div>
          <?php endif; ?>
        </li>
      <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <?php if ($admin): ?>
  <div class="col-lg-5">
    <form method="post" class="panel">
      <?= csrf_field() ?>
      <h3>Andika igikorwa</h3>
      <div class="mb-3"><label class="form-label">Izina</label><input class="form-control" name="title" required placeholder="Urugero: Gusura umunyamuryango urwaye"></div>
      <div class="mb-3"><label class="form-label">Icyiciro</label><select class="form-select" name="category"><?php foreach (ACTIVITY_CATS as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
      <div class="row g-3 mb-3">
        <div class="col-7"><label class="form-label">Itariki</label><input class="form-control" type="date" name="activity_date" required></div>
        <div class="col-5"><label class="form-label">Isaha</label><input class="form-control" type="time" name="start_time"></div>
      </div>
      <div class="mb-3"><label class="form-label">Aho bizabera</label><input class="form-control" name="location"></div>
      <div class="mb-3"><label class="form-label">Ibisobanuro</label><textarea class="form-control" name="description" rows="3"></textarea></div>
      <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="notify" value="1" id="nt" checked><label class="form-check-label" for="nt">Menyesha abaririmbyi bose</label></div>
      <button class="btn btn-primary w-100">Bika igikorwa</button>
    </form>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
