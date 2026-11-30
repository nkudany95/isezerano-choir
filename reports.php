<?php
require __DIR__ . '/includes/bootstrap.php';
require __DIR__ . '/includes/reports.php';
$u = require_perm('reports');
$type = array_key_exists(get('type'), REPORT_TYPES) ? get('type') : 'contributions';
$params = $_GET + ['from' => date('Y') . '-01', 'to' => current_period(), 'dfrom' => date('Y-m-01'), 'dto' => date('Y-m-d')];
$r = isset($_GET['type']) ? build_report($type, $params) : null;
$camps = rows('SELECT id, title FROM campaigns ORDER BY created_at DESC');
$exportQs = http_build_query(array_intersect_key($_GET, array_flip(['type', 'from', 'to', 'status', 'dfrom', 'dto', 'stype', 'sts', 'id'])));
$title = 'Raporo';
require __DIR__ . '/includes/header.php';
$sel = fn($k, $v) => (($params[$k] ?? '') === $v) ? 'selected' : '';
?>
<form class="panel no-print" method="get">
  <div class="row g-3 align-items-end">
    <div class="col-md-4"><label class="form-label">Ubwoko bwa raporo</label>
      <select class="form-select" name="type" onchange="this.form.submit()">
        <?php foreach (REPORT_TYPES as $k => $l): ?><option value="<?= $k ?>" <?= $type === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
      </select></div>
    <?php if ($type === 'contributions'): ?>
      <div class="col-md-2"><label class="form-label">Kuva (ukwezi)</label><input class="form-control" type="month" name="from" value="<?= e($params['from']) ?>"></div>
      <div class="col-md-2"><label class="form-label">Kugeza</label><input class="form-control" type="month" name="to" value="<?= e($params['to']) ?>"></div>
      <div class="col-md-2"><label class="form-label">Bande?</label><select class="form-select" name="status">
        <option value="">Bose</option><option value="paid" <?= $sel('status', 'paid') ?>>Abishyuye</option><option value="partial" <?= $sel('status', 'partial') ?>>Batanze igice</option><option value="pending" <?= $sel('status', 'pending') ?>>Ntibaratanga</option></select></div>
    <?php elseif (in_array($type, ['payments', 'attendance', 'absences'], true)): ?>
      <div class="col-md-2"><label class="form-label">Kuva</label><input class="form-control" type="date" name="dfrom" value="<?= e($params['dfrom']) ?>"></div>
      <div class="col-md-2"><label class="form-label">Kugeza</label><input class="form-control" type="date" name="dto" value="<?= e($params['dto']) ?>"></div>
      <?php if ($type === 'attendance'): ?>
        <div class="col-md-2"><label class="form-label">Igikorwa</label><select class="form-select" name="stype"><option value="">Byose</option><?php foreach (SESSION_TYPES as $k => $l): ?><option value="<?= $k ?>" <?= $sel('stype', $k) ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
      <?php elseif ($type === 'absences'): $sts = (array)($params['sts'] ?? ['absent']); ?>
        <div class="col-md-2"><label class="form-label">Imiterere</label>
          <?php foreach (['absent', 'late', 'excused'] as $k): ?><div class="form-check"><input class="form-check-input" type="checkbox" name="sts[]" value="<?= $k ?>" id="x<?= $k ?>" <?= in_array($k, $sts, true) ? 'checked' : '' ?>><label class="form-check-label" for="x<?= $k ?>"><?= ATT_STATUS[$k][0] ?></label></div><?php endforeach; ?></div>
      <?php endif; ?>
    <?php elseif ($type === 'campaign'): ?>
      <div class="col-md-4"><label class="form-label">Igikorwa</label><select class="form-select" name="id"><?php foreach ($camps as $c): ?><option value="<?= $c['id'] ?>" <?= (string)($params['id'] ?? '') === (string)$c['id'] ? 'selected' : '' ?>><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
    <?php endif; ?>
    <div class="col-md-2"><button class="btn btn-primary w-100">Erekana</button></div>
  </div>
</form>

<?php if ($r): ?>
<div class="panel">
  <div class="panel-head">
    <div><h2><?= e($r['title']) ?></h2><div class="muted"><?= e($r['subtitle']) ?></div></div>
    <div class="d-flex gap-2 no-print">
      <a class="btn btn-outline-success" href="export.php?<?= e($exportQs) ?>&format=xlsx"><i class="bi bi-file-earmark-excel"></i> Excel</a>
      <a class="btn btn-outline-danger" href="export.php?<?= e($exportQs) ?>&format=pdf"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
    </div>
  </div>
  <?php if (!$r['rows']): ?><p class="muted">Nta makuru abonetse muri iki gihe.</p><?php else: ?>
  <div class="table-wrap">
  <table class="table table-sm">
    <thead><tr><?php foreach ($r['headers'] as $h): ?><th><?= e($h) ?></th><?php endforeach; ?></tr></thead>
    <tbody>
    <?php foreach ($r['rows'] as $row): ?><tr><?php foreach (array_values($row) as $i => $v): ?>
      <td class="<?= is_int($v) ? 'num-cell' : '' ?>"><?= in_array($i, $r['money'], true) && is_int($v) ? number_format($v) : e($v) ?></td><?php endforeach; ?></tr><?php endforeach; ?>
    </tbody>
    <?php if ($r['totals']): ?><tfoot><tr class="fw-bold"><?php foreach (array_values($r['totals']) as $i => $v): ?><td class="<?= is_int($v) ? 'num-cell' : '' ?>"><?= in_array($i, $r['money'], true) && is_int($v) ? number_format($v) : e($v) ?></td><?php endforeach; ?></tr></tfoot><?php endif; ?>
  </table>
  </div>
  <?php endif; ?>
</div>
<?php else: ?>
<div class="empty panel"><h2>Hitamo raporo ushaka</h2><p>Hitamo ubwoko n'igihe, ukande “Erekana”. Ushobora kuyikuramo nka Excel cyangwa PDF.</p></div>
<?php endif;
require __DIR__ . '/includes/footer.php';
