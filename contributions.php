<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('finance');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && post('action') === 'open_period') {
    $p = post('period');
    if (valid_period($p)) {
        $n = ensure_period_dues($p);
        audit('open_period', $p);
        flash('success', period_label($p) . " yafunguwe: abaririmbyi $n bahawe umusanzu ugomba gutangwa.");
    }
    redirect('contributions.php?from=' . urlencode($p) . '&to=' . urlencode($p));
}

ensure_period_dues(current_period());
$from = valid_period(get('from')) ? get('from') : date('Y') . '-01';
$to = valid_period(get('to')) ? get('to') : current_period();
if ($from > $to) [$from, $to] = [$to, $from];
$periods = period_range($from, $to);
$status = in_array(get('status'), ['paid', 'partial', 'pending', 'over'], true) ? get('status') : '';

$tot = contribution_totals($periods);
$all = contribution_rows($periods);
$list = $status ? array_values(array_filter($all, fn($r) => $r['state'] === $status || ($status === 'paid' && $r['state'] === 'over'))) : $all;
$counts = array_count_values(array_column($all, 'state')) + ['paid' => 0, 'partial' => 0, 'pending' => 0, 'over' => 0];
$rate = $tot['expected'] ? $tot['paid'] / $tot['expected'] * 100 : 0;

$monthlyExpected = (int)val("SELECT COALESCE(SUM(monthly_amount),0) FROM users WHERE status='active'");
$activeCount = (int)val("SELECT COUNT(*) FROM users WHERE status='active' AND monthly_amount > 0");

// Month-by-month for the chart
$in = implode(',', array_fill(0, count($periods), '?'));
$byMonthExp = q("SELECT period, SUM(amount) FROM dues WHERE period IN ($in) GROUP BY period", $periods)->fetchAll(PDO::FETCH_KEY_PAIR);
$byMonthPaid = q("SELECT period, SUM(amount) FROM payments WHERE campaign_id IS NULL AND period IN ($in) GROUP BY period", $periods)->fetchAll(PDO::FETCH_KEY_PAIR);

// By contribution tier (icyiciro)
$tiers = rows("SELECT d.amount tier, COUNT(DISTINCT d.user_id) members, SUM(d.amount) expected, COALESCE(SUM(x.paid),0) paid
    FROM dues d LEFT JOIN (SELECT user_id, period, SUM(amount) paid FROM payments WHERE campaign_id IS NULL GROUP BY user_id, period) x
      ON x.user_id = d.user_id AND x.period = d.period
    WHERE d.period IN ($in) GROUP BY d.amount ORDER BY d.amount DESC", $periods);

// Cash position (all time)
$inMonthly = (int)val('SELECT COALESCE(SUM(amount),0) FROM payments WHERE campaign_id IS NULL');
$inCampaign = (int)val('SELECT COALESCE(SUM(amount),0) FROM payments WHERE campaign_id IS NOT NULL');
$out = (int)val('SELECT COALESCE(SUM(amount),0) FROM expenses');

$title = 'Imisanzu';
require __DIR__ . '/includes/header.php';
$qs = fn($extra) => '?' . http_build_query(array_merge(['from' => $from, 'to' => $to, 'status' => $status], $extra));
?>
<form class="panel no-print d-flex flex-wrap gap-3 align-items-end" method="get">
  <div><label class="form-label">Kuva</label><input class="form-control" type="month" name="from" value="<?= e($from) ?>"></div>
  <div><label class="form-label">Kugeza</label><input class="form-control" type="month" name="to" value="<?= e($to) ?>"></div>
  <div><label class="form-label">Uko bahagaze</label>
    <select class="form-select" name="status"><option value="">Bose</option>
      <option value="paid" <?= $status === 'paid' ? 'selected' : '' ?>>Bishyuye byuzuye</option>
      <option value="partial" <?= $status === 'partial' ? 'selected' : '' ?>>Batanze igice</option>
      <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Ntibaratanga</option>
      <option value="over" <?= $status === 'over' ? 'selected' : '' ?>>Barenzeho</option>
    </select></div>
  <button class="btn btn-primary">Erekana</button>
  <div class="ms-auto d-flex gap-2 flex-wrap">
    <a class="btn btn-outline-secondary" href="export.php?type=contributions&format=xlsx&from=<?= e($from) ?>&to=<?= e($to) ?>&status=<?= e($status) ?>"><i class="bi bi-file-earmark-excel"></i> Excel</a>
    <a class="btn btn-outline-secondary" href="export.php?type=contributions&format=pdf&from=<?= e($from) ?>&to=<?= e($to) ?>&status=<?= e($status) ?>"><i class="bi bi-file-earmark-pdf"></i> PDF</a>
  </div>
</form>

<div class="row g-3 mb-1">
  <div class="col-lg-4"><div class="panel h-100 d-flex flex-column justify-content-center">
    <?= arc_gauge($rate, 'byakusanyijwe, ' . (count($periods) > 1 ? period_label($from) . ' – ' . period_label($to) : period_label($from))) ?>
  </div></div>
  <div class="col-lg-8">
    <div class="stats mb-0">
      <div class="stat"><div class="lbl">Byitezwe</div><div class="num"><?= money($tot['expected']) ?></div></div>
      <div class="stat green"><div class="lbl">Byatanzwe</div><div class="num"><?= money($tot['paid']) ?></div></div>
      <div class="stat coral"><div class="lbl">Bisigaye kwishyurwa</div><div class="num"><?= money($tot['remaining']) ?></div></div>
      <div class="stat orchid"><div class="lbl">Byarenzeho (inguzanyo)</div><div class="num"><?= money($tot['over']) ?></div></div>
      <div class="stat amber"><div class="lbl">Byitezwe buri kwezi</div><div class="num"><?= money($monthlyExpected) ?></div><div class="small-note"><?= $activeCount ?> batanga</div></div>
      <div class="stat"><div class="lbl">Byitezwe ku mwaka</div><div class="num"><?= money($monthlyExpected * 12) ?></div></div>
    </div>
  </div>
</div>

<div class="stats">
  <a class="stat green text-decoration-none" href="<?= $qs(['status' => 'paid']) ?>"><div class="lbl">Bishyuye byuzuye</div><div class="num"><?= $counts['paid'] + $counts['over'] ?></div></a>
  <a class="stat amber text-decoration-none" href="<?= $qs(['status' => 'partial']) ?>"><div class="lbl">Batanze igice</div><div class="num"><?= $counts['partial'] ?></div></a>
  <a class="stat coral text-decoration-none" href="<?= $qs(['status' => 'pending']) ?>"><div class="lbl">Ntibaratanga</div><div class="num"><?= $counts['pending'] ?></div></a>
  <div class="stat"><div class="lbl">Amafaranga ari mu isanduku</div><div class="num"><?= money($inMonthly + $inCampaign - $out) ?></div><div class="small-note">Byinjiye <?= money($inMonthly + $inCampaign) ?>, byasohotse <?= money($out) ?></div></div>
</div>

<div class="row g-3">
  <div class="col-lg-7"><div class="panel h-100">
    <h3>Ukwezi ku kwezi</h3>
    <canvas id="chart" height="220"></canvas>
  </div></div>
  <div class="col-lg-5"><div class="panel h-100">
    <h3>Ibyiciro by'imisanzu</h3>
    <table class="table">
      <thead><tr><th>Icyiciro</th><th class="num-cell">Abantu</th><th class="num-cell">Byitezwe</th><th class="num-cell">Byatanzwe</th></tr></thead>
      <?php foreach ($tiers as $t): ?>
        <tr><td><?= money($t['tier']) ?></td><td class="num-cell"><?= (int)$t['members'] ?></td><td class="num-cell"><?= money($t['expected']) ?></td><td class="num-cell"><?= money($t['paid']) ?></td></tr>
      <?php endforeach; ?>
    </table>
    <form method="post" class="d-flex gap-2 align-items-end mt-3 no-print">
      <?= csrf_field() ?><input type="hidden" name="action" value="open_period">
      <div><label class="form-label">Fungura ukwezi</label><input class="form-control" type="month" name="period" value="<?= date('Y-m', strtotime('first day of next month')) ?>"></div>
      <button class="btn btn-outline-primary">Fungura</button>
    </form>
    <p class="small-note mt-2 mb-0">Ukwezi kugezweho gufungurwa ubwako. Gufungura ukwezi bishyiriraho buri muririmbyi umusanzu agomba gutanga.</p>
  </div></div>
</div>

<div class="panel mt-3">
  <div class="panel-head">
    <h3><?= count($list) ?> <?= $status ? 'mu bo washakaga' : 'abaririmbyi' ?></h3>
    <div class="d-flex gap-2"><input class="form-control" placeholder="Shakisha..." data-filter="#ct">
      <a class="btn btn-primary text-nowrap" href="payments.php?mode=bulk&period=<?= e($to) ?>">Andika benshi</a></div>
  </div>
  <div class="table-wrap">
  <table class="table" id="ct">
    <thead><tr><th>No</th><th>Amazina</th><th class="num-cell">Icyiciro</th><th class="num-cell">Agomba</th><th class="num-cell">Yatanze</th><th class="num-cell">Asigaye</th><th>Imiterere</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($list as $r): ?>
      <tr data-row>
        <td class="muted"><?= e($r['member_no']) ?></td>
        <td><a href="member.php?id=<?= $r['id'] ?>"><?= e($r['full_name']) ?></a></td>
        <td class="num-cell"><?= money($r['monthly_amount']) ?></td>
        <td class="num-cell"><?= money($r['due']) ?></td>
        <td class="num-cell"><?= money($r['paid']) ?></td>
        <td class="num-cell"><?= money($r['remaining']) ?></td>
        <td><?= status_badge($r['due'], $r['paid']) ?></td>
        <td class="text-end no-print"><a href="payments.php?user=<?= $r['id'] ?>&period=<?= e($to) ?>" title="Andika ubwishyu"><i class="bi bi-plus-circle"></i></a></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<?php
$labels = array_map('period_label', $periods);
$exp = array_map(fn($p) => (int)($byMonthExp[$p] ?? 0), $periods);
$paid = array_map(fn($p) => (int)($byMonthPaid[$p] ?? 0), $periods);
$extraJs = '<script src="assets/vendor/chart/chart.umd.min.js"></script><script>
new Chart(document.getElementById("chart"), {type: "bar", data: {labels: ' . json_encode($labels) . ', datasets: [
 {label: "Byitezwe", data: ' . json_encode($exp) . ', backgroundColor: "#D9DEF0", borderRadius: 6},
 {label: "Byatanzwe", data: ' . json_encode($paid) . ', backgroundColor: "#2747C7", borderRadius: 6}]},
 options: {plugins: {legend: {position: "bottom"}}, scales: {y: {ticks: {callback: v => v.toLocaleString() + " Frw"}}}}});
</script>';
require __DIR__ . '/includes/footer.php';
