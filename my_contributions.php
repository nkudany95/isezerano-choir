<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
ensure_period_dues(current_period());

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'claim') {
    $amount = (int)post('amount');
    $campaignId = post('kind') === 'campaign' ? (int)post('campaign_id') : null;
    $period = $campaignId ? null : post('period');
    $method = in_array(post('method'), PAY_METHODS, true) ? post('method') : 'MTN MoMo';
    if ($amount <= 0 || (!$campaignId && !valid_period((string)$period))) {
        flash('error', 'Andika amafaranga watanze n\'ukwezi yatangiwe.');
        redirect('my_contributions.php#claim');
    }
    try {
        $proof = handle_upload('proof', 'proofs', ['image', 'doc']);
    } catch (RuntimeException $ex) {
        flash('error', $ex->getMessage());
        redirect('my_contributions.php#claim');
    }
    q('INSERT INTO claims (user_id, period, campaign_id, amount, method, reference, paid_on, proof_file) VALUES (?,?,?,?,?,?,?,?)',
        [$u['id'], $period, $campaignId, $amount, $method, post('reference') ?: null, post('paid_on') ?: null, $proof['path'] ?? null]);
    $cid = (int)db()->lastInsertId();
    $msg = post('message') ?: 'Natanze ' . money($amount) . ' ariko sindabona ko byanditswe.';
    q('INSERT INTO claim_messages (claim_id, user_id, message, file) VALUES (?,?,?,?)', [$cid, $u['id'], $msg, $proof['path'] ?? null]);
    notify_roles(['finance'], 'Icyemezo gishya cy\'ubwishyu', $u['full_name'] . ' avuga ko yatanze ' . money($amount) . '.', "claim.php?id=$cid");
    flash('success', 'Icyemezo cyawe cyoherejwe ku mubitsi. Uzabona imenyesha nibimara kwemezwa.');
    redirect("claim.php?id=$cid");
}

$months = rows("SELECT d.period, d.amount due, COALESCE(x.paid,0) paid FROM dues d
    LEFT JOIN (SELECT period, SUM(amount) paid FROM payments WHERE user_id = ? AND campaign_id IS NULL GROUP BY period) x ON x.period = d.period
    WHERE d.user_id = ? ORDER BY d.period DESC", [$u['id'], $u['id']]);
$owed = array_sum(array_map(fn($r) => max(0, $r['due'] - $r['paid']), $months));
$yearPaid = (int)val("SELECT COALESCE(SUM(amount),0) FROM payments WHERE user_id = ? AND campaign_id IS NULL AND period LIKE ?", [$u['id'], date('Y') . '-%']);
$claims = rows('SELECT c.*, k.title camp FROM claims c LEFT JOIN campaigns k ON k.id = c.campaign_id WHERE c.user_id = ? ORDER BY c.created_at DESC LIMIT 20', [$u['id']]);
$campaigns = rows("SELECT * FROM campaigns WHERE status = 'open' ORDER BY end_date");
$cur = $months[0] ?? ['due' => 0, 'paid' => 0, 'period' => current_period()];

// Transparency: how the choir's money is used this year
$year = date('Y');
$inYear = (int)val('SELECT COALESCE(SUM(amount),0) FROM payments WHERE YEAR(paid_on) = ?', [$year]);
$expByCat = rows('SELECT category, SUM(amount) total FROM expenses WHERE YEAR(spent_on) = ? GROUP BY category ORDER BY total DESC', [$year]);
$outYear = array_sum(array_column($expByCat, 'total'));

$title = 'Imisanzu yanjye';
require __DIR__ . '/includes/header.php';
$claimLabels = ['pending' => ['Bitegereje', 'pending'], 'approved' => ['Byemejwe', 'paid'], 'rejected' => ['Byanzwe', 'muted']];
?>
<div class="stats">
  <div class="stat <?= $cur['paid'] >= $cur['due'] ? 'green' : 'coral' ?>"><div class="lbl"><?= e(period_label($cur['period'])) ?></div><div class="num"><?= money($cur['paid']) ?></div><div class="small-note">kuri <?= money($cur['due']) ?> <?= status_badge((int)$cur['due'], (int)$cur['paid']) ?></div></div>
  <div class="stat <?= $owed ? 'amber' : 'green' ?>"><div class="lbl">Ibyo nsigaje byose</div><div class="num"><?= money($owed) ?></div></div>
  <div class="stat"><div class="lbl">Natanze muri <?= $year ?></div><div class="num"><?= money($yearPaid) ?></div></div>
  <div class="stat orchid"><div class="lbl">Umusanzu wanjye wa buri kwezi</div><div class="num"><?= money($u['monthly_amount']) ?></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="panel">
      <h3>Amateka y'imisanzu yanjye</h3>
      <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Ukwezi</th><th class="num-cell">Ngomba</th><th class="num-cell">Natanze</th><th class="num-cell">Nsigaje</th><th></th></tr></thead>
        <?php foreach ($months as $r): ?>
          <tr><td><?= e(period_label($r['period'])) ?></td><td class="num-cell"><?= money($r['due']) ?></td><td class="num-cell"><?= money($r['paid']) ?></td>
            <td class="num-cell"><?= money(max(0, $r['due'] - $r['paid'])) ?></td><td><?= status_badge((int)$r['due'], (int)$r['paid']) ?></td></tr>
        <?php endforeach; ?>
      </table>
      </div>
    </div>
    <?php if ($claims): ?>
    <div class="panel">
      <h3>Ibyemezo nohereje</h3>
      <ul class="list-clean">
      <?php foreach ($claims as $c): [$l, $cls] = $claimLabels[$c['status']]; ?>
        <li class="d-flex justify-content-between gap-2"><a href="claim.php?id=<?= $c['id'] ?>"><?= money($c['amount']) ?>, <?= $c['campaign_id'] ? e($c['camp']) : e(period_label($c['period'])) ?></a>
          <span><span class="small-note"><?= ago($c['created_at']) ?></span> <span class="pill pill-<?= $cls ?>"><?= $l ?></span></span></li>
      <?php endforeach; ?>
      </ul>
    </div>
    <?php endif; ?>
    <div class="panel">
      <h3>Uko imisanzu ikoreshwa muri <?= $year ?></h3>
      <p class="muted">Byinjiye: <b><?= money($inYear) ?></b>. Byakoreshejwe: <b><?= money($outYear) ?></b>.</p>
      <?php if ($expByCat): ?>
      <ul class="list-clean"><?php foreach ($expByCat as $x): ?><li class="d-flex justify-content-between"><span><?= e($x['category']) ?></span><b><?= money($x['total']) ?></b></li><?php endforeach; ?></ul>
      <?php else: ?><p class="small-note mb-0">Nta byakoreshejwe biranditswe uyu mwaka.</p><?php endif; ?>
    </div>
  </div>

  <div class="col-lg-5">
    <?php if (setting('momo_number')): ?>
    <div class="panel">
      <h3>Uko watanga umusanzu</h3>
      <p class="mb-1">MoMo: <b><?= e(setting('momo_number')) ?></b><?= setting('momo_name') ? ' (' . e(setting('momo_name')) . ')' : '' ?></p>
      <p class="small-note mb-0">Umaze kohereza, ohereza icyemezo hano hasi kugira ngo umubitsi akwandikire vuba.</p>
    </div>
    <?php endif; ?>
    <form method="post" enctype="multipart/form-data" class="panel" id="claim">
      <?= csrf_field() ?><input type="hidden" name="action" value="claim">
      <h3>Natanze ariko sinabona ko byanditswe</h3>
      <p class="small-note">Ohereza ifoto y'ubutumwa bwa MoMo cyangwa inyemezabwishyu. Umubitsi azabigenzura akwemeze.</p>
      <div class="mb-3"><label class="form-label">Natangiye</label>
        <select class="form-select" name="kind" onchange="document.getElementById('cp').style.display=this.value==='monthly'?'':'none';document.getElementById('cc').style.display=this.value==='campaign'?'':'none'">
          <option value="monthly">Umusanzu wa buri kwezi</option>
          <?php if ($campaigns): ?><option value="campaign">Umusanzu udasanzwe</option><?php endif; ?>
        </select></div>
      <div class="mb-3" id="cp"><label class="form-label">Ukwezi</label><input class="form-control" type="month" name="period" value="<?= current_period() ?>"></div>
      <div class="mb-3" id="cc" style="display:none"><label class="form-label">Igikorwa</label>
        <select class="form-select" name="campaign_id"><?php foreach ($campaigns as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
      <div class="row g-3 mb-3">
        <div class="col-6"><label class="form-label">Amafaranga</label><input class="form-control" type="number" name="amount" min="1" required value="<?= (int)$u['monthly_amount'] ?>"></div>
        <div class="col-6"><label class="form-label">Uburyo</label><select class="form-select" name="method"><?php foreach (PAY_METHODS as $m): ?><option <?= $m === 'MTN MoMo' ? 'selected' : '' ?>><?= $m ?></option><?php endforeach; ?></select></div>
        <div class="col-6"><label class="form-label">Itariki natangiyeho</label><input class="form-control" type="date" name="paid_on" value="<?= date('Y-m-d') ?>"></div>
        <div class="col-6"><label class="form-label">Nomero y'ubwishyu</label><input class="form-control" name="reference" placeholder="Transaction ID"></div>
      </div>
      <div class="mb-3"><label class="form-label">Icyemezo (ifoto cyangwa PDF)</label><input class="form-control" type="file" name="proof" accept="image/*,.pdf"></div>
      <div class="mb-3"><label class="form-label">Ubutumwa</label><textarea class="form-control" name="message" rows="2" placeholder="Urugero: Nohereje ku wa 5 ariko sindabona imenyesha."></textarea></div>
      <button class="btn btn-orchid w-100">Ohereza icyemezo</button>
    </form>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
