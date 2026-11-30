<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('discipline');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'close') {
        q("UPDATE discipline_cases SET status = 'closed' WHERE id = ?", [(int)post('id')]);
        flash('success', 'Ikibazo cyafunzwe.');
    } else {
        $mid = (int)post('user_id');
        if ($mid && post('description') !== '') {
            q('INSERT INTO discipline_cases (user_id, case_date, description, action_taken, recorded_by) VALUES (?,?,?,?,?)',
                [$mid, post('case_date') ?: date('Y-m-d'), post('description'), post('action_taken') ?: null, $u['id']]);
            if (post('notify') === '1') notify($mid, 'Ubutumwa buvuye ku ushinzwe imyitwarire', mb_substr(post('description'), 0, 300), 'dashboard.php');
            audit('discipline_case', "user $mid");
            flash('success', 'Byanditswe.');
        }
    }
    redirect('discipline.php');
}

$days = (int)(get('days') ?: 30);
$threshold = (int)setting('absence_alert', '3');
$watch = rows("SELECT u.id, u.full_name, u.voice, u.phone, SUM(a.status='absent') absent, SUM(a.status='late') late, COUNT(*) total
    FROM attendance a JOIN att_sessions s ON s.id = a.session_id JOIN users u ON u.id = a.user_id
    WHERE s.session_date >= (CURDATE() - INTERVAL ? DAY) AND u.status = 'active'
    GROUP BY u.id HAVING absent >= ? OR late >= ? ORDER BY absent DESC, late DESC", [$days, $threshold, $threshold]);
$cases = rows('SELECT c.*, u.full_name FROM discipline_cases c JOIN users u ON u.id = c.user_id ORDER BY c.status, c.case_date DESC LIMIT 100');
$members = rows("SELECT id, full_name FROM users WHERE status = 'active' ORDER BY full_name");
$title = 'Imyitwarire';
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-7">
    <div class="panel">
      <div class="panel-head"><h3>Abakwiye gukurikiranwa</h3>
        <form><select class="form-select" name="days" onchange="this.form.submit()"><?php foreach ([30 => 'Iminsi 30', 60 => 'Iminsi 60', 90 => 'Iminsi 90'] as $k => $l): ?><option value="<?= $k ?>" <?= $days === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></form></div>
      <p class="small-note">Abasibye cyangwa abakerewe inshuro <?= $threshold ?> cyangwa zirenga. Umubare uhindurirwa mu igenamiterere.</p>
      <?php if (!$watch): ?><p class="muted mb-0">Nta muntu urenze uru rugero. Ni byiza!</p><?php endif; ?>
      <div class="table-wrap">
      <table class="table">
        <?php if ($watch): ?><thead><tr><th>Amazina</th><th class="num-cell">Ntiyaje</th><th class="num-cell">Yakerewe</th><th class="num-cell">Ibikorwa</th></tr></thead><?php endif; ?>
        <?php foreach ($watch as $w): ?>
          <tr><td><a href="member.php?id=<?= $w['id'] ?>"><?= e($w['full_name']) ?></a><div class="small-note"><?= e($w['voice']) ?> <?= e($w['phone']) ?></div></td>
            <td class="num-cell"><span class="pill pill-pending"><?= (int)$w['absent'] ?></span></td><td class="num-cell"><?= (int)$w['late'] ?></td><td class="num-cell"><?= (int)$w['total'] ?></td></tr>
        <?php endforeach; ?>
      </table>
      </div>
    </div>
    <div class="panel">
      <h3>Ibibazo byanditswe</h3>
      <ul class="list-clean">
        <?php foreach ($cases as $c): ?>
          <li class="d-flex justify-content-between gap-2">
            <div><b><?= e($c['full_name']) ?></b> <span class="muted">(<?= date_rw($c['case_date']) ?>)</span><div><?= e($c['description']) ?></div><div class="small-note"><?= e($c['action_taken'] ?? '') ?></div></div>
            <?php if ($c['status'] === 'open'): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="close"><input type="hidden" name="id" value="<?= $c['id'] ?>"><button class="btn btn-sm btn-outline-secondary text-nowrap">Funga</button></form>
            <?php else: ?><span class="pill pill-muted">Cyafunzwe</span><?php endif; ?>
          </li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>
  <div class="col-lg-5">
    <form method="post" class="panel">
      <?= csrf_field() ?>
      <h3>Andika ikibazo cy'imyitwarire</h3>
      <div class="mb-3"><label class="form-label">Umuririmbyi</label><select class="form-select" name="user_id" required><option value="">Hitamo...</option><?php foreach ($members as $m): ?><option value="<?= $m['id'] ?>"><?= e($m['full_name']) ?></option><?php endforeach; ?></select></div>
      <div class="mb-3"><label class="form-label">Itariki</label><input class="form-control" type="date" name="case_date" value="<?= date('Y-m-d') ?>"></div>
      <div class="mb-3"><label class="form-label">Ibyabaye</label><textarea class="form-control" name="description" rows="3" required></textarea></div>
      <div class="mb-3"><label class="form-label">Icyemezo cyafashwe</label><input class="form-control" name="action_taken" placeholder="Urugero: yaganirijwe, yihanangirijwe"></div>
      <div class="form-check mb-3"><input class="form-check-input" type="checkbox" name="notify" value="1" id="nt"><label class="form-check-label" for="nt">Mwoherereze ubu butumwa</label></div>
      <button class="btn btn-primary w-100">Bika</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
