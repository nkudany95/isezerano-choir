<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('finance');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = post('action');
    $method = in_array(post('method'), PAY_METHODS, true) ? post('method') : 'Cash';
    $date = post('paid_on') ?: date('Y-m-d');

    if ($action === 'record') {
        $uid = (int)post('user_id');
        $amount = (int)post('amount');
        $campaignId = post('kind') === 'campaign' ? (int)post('campaign_id') : null;
        $period = $campaignId ? null : post('period');
        if (!row('SELECT id FROM users WHERE id = ?', [$uid]) || $amount <= 0 || (!$campaignId && !valid_period((string)$period))) {
            flash('error', 'Hitamo umuririmbyi, ukwezi, kandi wandike amafaranga arenze 0.');
        } else {
            record_payment($uid, $period, $campaignId, $amount, $method, post('reference'), $date, post('note'));
            flash('success', 'Ubwishyu bwa ' . money($amount) . ' bwanditswe.');
        }
        redirect('payments.php');
    }

    if ($action === 'bulk') {
        $period = post('period');
        $n = 0; $sum = 0;
        if (valid_period($period)) {
            foreach ((array)($_POST['amounts'] ?? []) as $uid => $amt) {
                $amt = (int)$amt;
                if ($amt > 0) { record_payment((int)$uid, $period, null, $amt, $method, '', $date, 'Byanditswe mu itsinda'); $n++; $sum += $amt; }
            }
        }
        flash('success', "Ubwishyu $n bwanditswe, byose hamwe " . money($sum) . '.');
        redirect('payments.php?mode=bulk&period=' . urlencode($period));
    }

    if ($action === 'delete') {
        $p = row('SELECT * FROM payments WHERE id = ?', [(int)post('id')]);
        if ($p) {
            q('DELETE FROM payments WHERE id = ?', [$p['id']]);
            audit('payment_delete', json_encode($p));
            flash('success', 'Ubwishyu bwasibwe.');
        }
        redirect('payments.php');
    }
}

$members = rows("SELECT id, full_name, member_no, monthly_amount FROM users WHERE status = 'active' ORDER BY full_name");
$campaigns = rows("SELECT id, title FROM campaigns WHERE status = 'open' ORDER BY title");
$mode = get('mode');
$period = valid_period(get('period')) ? get('period') : current_period();
$title = 'Kwandika ubwishyu';
require __DIR__ . '/includes/header.php';
?>
<ul class="nav nav-pills mb-3">
  <li class="nav-item"><a class="nav-link <?= $mode !== 'bulk' ? 'active' : '' ?>" href="payments.php">Umwe umwe</a></li>
  <li class="nav-item"><a class="nav-link <?= $mode === 'bulk' ? 'active' : '' ?>" href="payments.php?mode=bulk&period=<?= e($period) ?>">Benshi icyarimwe (nyuma y'imyitozo)</a></li>
</ul>

<?php if ($mode === 'bulk'):
  ensure_period_dues($period);
  $rowsB = contribution_rows([$period]); ?>
<form method="post" class="panel">
  <?= csrf_field() ?><input type="hidden" name="action" value="bulk">
  <div class="panel-head">
    <div class="d-flex gap-2 flex-wrap align-items-end">
      <div><label class="form-label">Ukwezi</label><input class="form-control" type="month" name="period" value="<?= e($period) ?>" onchange="location='payments.php?mode=bulk&period='+this.value"></div>
      <div><label class="form-label">Uburyo</label><select class="form-select" name="method"><?php foreach (PAY_METHODS as $m): ?><option><?= $m ?></option><?php endforeach; ?></select></div>
      <div><label class="form-label">Itariki</label><input class="form-control" type="date" name="paid_on" value="<?= date('Y-m-d') ?>"></div>
    </div>
    <input class="form-control" style="max-width:260px" placeholder="Shakisha izina..." data-filter="#bt">
  </div>
  <p class="small-note">Andika amafaranga buri wese yatanze none. Kanda “Yose” kugira ngo hajyemo ayo asigaje yose. Abo usize ubusa ntibandikwa.</p>
  <div class="table-wrap">
  <table class="table" id="bt">
    <thead><tr><th>Amazina</th><th class="num-cell">Agomba</th><th class="num-cell">Yatanze</th><th class="num-cell">Asigaye</th><th style="width:220px">Atanze none</th></tr></thead>
    <tbody>
    <?php foreach ($rowsB as $r): $left = max(0, $r['remaining']); ?>
      <tr data-row>
        <td><?= e($r['full_name']) ?></td>
        <td class="num-cell"><?= money($r['due']) ?></td>
        <td class="num-cell"><?= money($r['paid']) ?></td>
        <td class="num-cell"><?= $left ? money($left) : status_badge($r['due'], $r['paid']) ?></td>
        <td><div class="input-group input-group-sm">
          <input class="form-control" type="number" min="0" step="500" name="amounts[<?= $r['id'] ?>]" id="am<?= $r['id'] ?>">
          <?php if ($left): ?><button type="button" class="btn btn-outline-secondary" onclick="document.getElementById('am<?= $r['id'] ?>').value=<?= $left ?>">Yose</button><?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <div class="sticky-save"><span class="small-note">Buri wese wanditswe ahabwa imenyesha ko ubwishyu bwe bwakiriwe.</span><button class="btn btn-primary">Bika ubwishyu bwose</button></div>
</form>

<?php else:
  $pre = (int)get('user');
  $recent = rows('SELECT p.*, u.full_name, c.title camp, r.full_name rec FROM payments p JOIN users u ON u.id = p.user_id
      LEFT JOIN campaigns c ON c.id = p.campaign_id LEFT JOIN users r ON r.id = p.recorded_by ORDER BY p.created_at DESC LIMIT 60'); ?>
<div class="row g-3">
  <div class="col-lg-5">
    <form method="post" class="panel">
      <?= csrf_field() ?><input type="hidden" name="action" value="record">
      <h3>Andika ubwishyu</h3>
      <div class="mb-3"><label class="form-label">Umuririmbyi</label>
        <select class="form-select" name="user_id" required><option value="">Hitamo...</option>
          <?php foreach ($members as $m): ?><option value="<?= $m['id'] ?>" <?= $pre === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['full_name']) ?> (<?= money($m['monthly_amount']) ?>)</option><?php endforeach; ?>
        </select></div>
      <div class="mb-3"><label class="form-label">Ni ubwishyu bw'iki?</label>
        <select class="form-select" name="kind" id="kind" onchange="document.getElementById('kp').style.display=this.value==='monthly'?'':'none';document.getElementById('kc').style.display=this.value==='campaign'?'':'none'">
          <option value="monthly">Umusanzu wa buri kwezi</option>
          <?php if ($campaigns): ?><option value="campaign">Umusanzu udasanzwe</option><?php endif; ?>
        </select></div>
      <div class="mb-3" id="kp"><label class="form-label">Ukwezi</label><input class="form-control" type="month" name="period" value="<?= e($period) ?>"></div>
      <div class="mb-3" id="kc" style="display:none"><label class="form-label">Igikorwa</label>
        <select class="form-select" name="campaign_id"><?php foreach ($campaigns as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
      <div class="row g-3 mb-3">
        <div class="col-6"><label class="form-label">Amafaranga</label><input class="form-control" type="number" name="amount" min="1" required></div>
        <div class="col-6"><label class="form-label">Uburyo</label><select class="form-select" name="method"><?php foreach (PAY_METHODS as $m): ?><option><?= $m ?></option><?php endforeach; ?></select></div>
        <div class="col-6"><label class="form-label">Itariki</label><input class="form-control" type="date" name="paid_on" value="<?= date('Y-m-d') ?>"></div>
        <div class="col-6"><label class="form-label">Nomero y'ubwishyu</label><input class="form-control" name="reference" placeholder="MoMo ID"></div>
      </div>
      <div class="mb-3"><label class="form-label">Icyitonderwa</label><input class="form-control" name="note"></div>
      <button class="btn btn-primary w-100">Bika ubwishyu</button>
    </form>
  </div>
  <div class="col-lg-7">
    <div class="panel">
      <div class="panel-head"><h3>Ubwishyu buheruka</h3><input class="form-control" style="max-width:220px" placeholder="Shakisha..." data-filter="#pt"></div>
      <div class="table-wrap">
      <table class="table" id="pt">
        <thead><tr><th>Itariki</th><th>Amazina</th><th>Ni iki</th><th class="num-cell">Amafaranga</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($recent as $p): ?>
          <tr data-row>
            <td class="text-nowrap"><?= date_rw($p['paid_on']) ?></td>
            <td><?= e($p['full_name']) ?><div class="small-note"><?= e($p['method']) ?><?= $p['reference'] ? ', ' . e($p['reference']) : '' ?><?= $p['rec'] ? ', yanditswe na ' . e($p['rec']) : '' ?></div></td>
            <td><?= $p['campaign_id'] ? '<span class="pill pill-orchid">' . e($p['camp']) . '</span>' : e(period_label($p['period'])) ?></td>
            <td class="num-cell"><?= money($p['amount']) ?></td>
            <td><form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>">
              <button class="btn btn-sm btn-link text-danger p-0" data-confirm="Uremeza gusiba ubu bwishyu bwa <?= money($p['amount']) ?>?" title="Siba"><i class="bi bi-trash"></i></button></form></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      </div>
    </div>
  </div>
</div>
<?php endif;
require __DIR__ . '/includes/footer.php';
