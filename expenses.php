<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('finance');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('action') === 'delete') {
        $x = row('SELECT * FROM expenses WHERE id = ?', [(int)post('id')]);
        if ($x) { q('DELETE FROM expenses WHERE id = ?', [$x['id']]); audit('expense_delete', json_encode($x)); flash('success', 'Byasibwe.'); }
        redirect('expenses.php');
    }
    $amount = (int)post('amount');
    if (post('title') === '' || $amount <= 0) { flash('error', 'Andika icyo amafaranga yakoreshejwe n\'ingano yayo.'); redirect('expenses.php'); }
    try { $f = handle_upload('receipt', 'receipts', ['image', 'doc']); }
    catch (RuntimeException $ex) { flash('error', $ex->getMessage()); redirect('expenses.php'); }
    $cat = in_array(post('category'), EXPENSE_CATS, true) ? post('category') : 'Ibindi';
    q('INSERT INTO expenses (title, category, amount, spent_on, campaign_id, receipt_file, recorded_by) VALUES (?,?,?,?,?,?,?)',
        [post('title'), $cat, $amount, post('spent_on') ?: date('Y-m-d'), (int)post('campaign_id') ?: null, $f['path'] ?? null, $u['id']]);
    audit('expense', post('title') . " $amount");
    flash('success', 'Ibyasohotse byanditswe.');
    redirect('expenses.php');
}

$year = (int)(get('year') ?: date('Y'));
$list = rows('SELECT x.*, c.title camp FROM expenses x LEFT JOIN campaigns c ON c.id = x.campaign_id WHERE YEAR(x.spent_on) = ? ORDER BY x.spent_on DESC', [$year]);
$byCat = rows('SELECT category, SUM(amount) t FROM expenses WHERE YEAR(spent_on) = ? GROUP BY category ORDER BY t DESC', [$year]);
$in = (int)val('SELECT COALESCE(SUM(amount),0) FROM payments WHERE YEAR(paid_on) = ?', [$year]);
$out = array_sum(array_column($byCat, 't'));
$camps = rows('SELECT id, title FROM campaigns ORDER BY created_at DESC');
$title = 'Ibyasohotse';
require __DIR__ . '/includes/header.php';
?>
<div class="stats">
  <div class="stat green"><div class="lbl">Byinjiye muri <?= $year ?></div><div class="num"><?= money($in) ?></div></div>
  <div class="stat coral"><div class="lbl">Byasohotse muri <?= $year ?></div><div class="num"><?= money($out) ?></div></div>
  <div class="stat"><div class="lbl">Bisigaye</div><div class="num"><?= money($in - $out) ?></div></div>
</div>
<div class="row g-3">
  <div class="col-lg-5">
    <form method="post" enctype="multipart/form-data" class="panel">
      <?= csrf_field() ?>
      <h3>Andika ibyasohotse</h3>
      <div class="mb-3"><label class="form-label">Byakoreshejwe iki</label><input class="form-control" name="title" required></div>
      <div class="row g-3 mb-3">
        <div class="col-6"><label class="form-label">Amafaranga</label><input class="form-control" type="number" min="1" name="amount" required></div>
        <div class="col-6"><label class="form-label">Itariki</label><input class="form-control" type="date" name="spent_on" value="<?= date('Y-m-d') ?>"></div>
        <div class="col-6"><label class="form-label">Icyiciro</label><select class="form-select" name="category"><?php foreach (EXPENSE_CATS as $x): ?><option><?= e($x) ?></option><?php endforeach; ?></select></div>
        <div class="col-6"><label class="form-label">Igikorwa (niba gihari)</label><select class="form-select" name="campaign_id"><option value="">—</option><?php foreach ($camps as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
      </div>
      <div class="mb-3"><label class="form-label">Inyemezabwishyu</label><input class="form-control" type="file" name="receipt" accept="image/*,.pdf"></div>
      <button class="btn btn-primary w-100">Bika</button>
    </form>
    <div class="panel"><h3>Ku byiciro</h3>
      <ul class="list-clean"><?php foreach ($byCat as $b): ?><li class="d-flex justify-content-between"><span><?= e($b['category']) ?></span><b><?= money($b['t']) ?></b></li><?php endforeach; ?></ul></div>
  </div>
  <div class="col-lg-7">
    <div class="panel">
      <div class="panel-head"><h3>Urutonde rwa <?= $year ?></h3>
        <form><select class="form-select" name="year" onchange="this.form.submit()"><?php for ($y = (int)date('Y'); $y >= 2026; $y--): ?><option <?= $y === $year ? 'selected' : '' ?>><?= $y ?></option><?php endfor; ?></select></form></div>
      <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Itariki</th><th>Icyakoreshejwe</th><th class="num-cell">Amafaranga</th><th></th></tr></thead>
        <?php foreach ($list as $x): ?>
          <tr><td class="text-nowrap"><?= date_rw($x['spent_on']) ?></td>
            <td><?= e($x['title']) ?><div class="small-note"><?= e($x['category']) ?><?= $x['camp'] ? ', ' . e($x['camp']) : '' ?><?= $x['receipt_file'] ? ' <a href="' . file_url($x['receipt_file']) . '" target="_blank">inyemezabwishyu</a>' : '' ?></div></td>
            <td class="num-cell"><?= money($x['amount']) ?></td>
            <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="btn btn-sm btn-link text-danger p-0" data-confirm="Siba ibi byasohotse?"><i class="bi bi-trash"></i></button></form></td></tr>
        <?php endforeach; ?>
      </table>
      </div>
    </div>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
