<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$id = (int)get('id');
$c = row('SELECT * FROM campaigns WHERE id = ?', [$id]);
if (!$c) redirect('campaigns.php');
$fin = can('finance');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $fin) {
    $action = post('action');
    if ($action === 'toggle') {
        q('UPDATE campaigns SET status = ? WHERE id = ?', [$c['status'] === 'open' ? 'closed' : 'open', $id]);
        flash('success', $c['status'] === 'open' ? 'Igikorwa cyafunzwe.' : 'Igikorwa cyongeye gufungurwa.');
    }
    if ($action === 'shares' && $c['share_mode'] === 'custom') {
        $st = db()->prepare('INSERT INTO campaign_shares (campaign_id, user_id, amount) VALUES (?,?,?) ON DUPLICATE KEY UPDATE amount = VALUES(amount)');
        foreach ((array)($_POST['share'] ?? []) as $uid => $amt) $st->execute([$id, (int)$uid, max(0, (int)$amt)]);
        flash('success', 'Uruhare rwa buri wese rwabitswe.');
    }
    if ($action === 'extend' && post('end_date')) {
        q('UPDATE campaigns SET end_date = ? WHERE id = ?', [post('end_date'), $id]);
        notify_all('Igihe cya “' . $c['title'] . '” cyongerewe', 'Bizarangira ' . date_rw(post('end_date')) . '.', "campaign.php?id=$id");
        flash('success', 'Itariki yo kurangiza yahinduwe.');
    }
    redirect("campaign.php?id=$id");
}

$collected = (int)val('SELECT COALESCE(SUM(amount),0) FROM payments WHERE campaign_id = ?', [$id]);
$spent = (int)val('SELECT COALESCE(SUM(amount),0) FROM expenses WHERE campaign_id = ?', [$id]);
$daysLeft = (int)floor((strtotime($c['end_date']) - strtotime('today')) / 86400);
$myShare = campaign_share($c, $u['id']);
$myPaid = (int)val('SELECT COALESCE(SUM(amount),0) FROM payments WHERE campaign_id = ? AND user_id = ?', [$id, $u['id']]);

if ($fin) {
    $people = rows("SELECT u.id, u.full_name, COALESCE(s.amount, ?) share, COALESCE(p.paid,0) paid FROM users u
        LEFT JOIN campaign_shares s ON s.campaign_id = ? AND s.user_id = u.id
        LEFT JOIN (SELECT user_id, SUM(amount) paid FROM payments WHERE campaign_id = ? GROUP BY user_id) p ON p.user_id = u.id
        WHERE u.status = 'active' OR p.paid IS NOT NULL ORDER BY u.full_name",
        [$c['share_mode'] === 'custom' ? 0 : (int)$c['default_share'], $id, $id]);
    $expectedTotal = $c['share_mode'] === 'free' ? (int)$c['target_amount'] : array_sum(array_column($people, 'share'));
    $paidCount = count(array_filter($people, fn($p) => $p['paid'] > 0 && $p['paid'] >= $p['share']));
}
$target = (int)$c['target_amount'] ?: ($expectedTotal ?? 0);

$title = $c['title'];
require __DIR__ . '/includes/header.php';
?>
<div class="row g-3">
  <div class="col-lg-4">
    <div class="panel">
      <?= arc_gauge($target ? $collected / $target * 100 : 0, 'by\'amafaranga akenewe') ?>
      <dl class="mt-3 mb-0">
        <dt>Akenewe</dt><dd><?= $target ? money($target) : '—' ?></dd>
        <dt>Byakusanyijwe</dt><dd><?= money($collected) ?></dd>
        <?php if ($spent): ?><dt>Byakoreshejwe</dt><dd><?= money($spent) ?></dd><?php endif; ?>
        <dt>Igihe</dt><dd><?= date_rw($c['start_date']) ?> kugeza <?= date_rw($c['end_date']) ?>
          <?php if ($c['status'] === 'open'): ?><br><span class="pill <?= $daysLeft < 0 ? 'pill-pending' : 'pill-info' ?>"><?= $daysLeft < 0 ? 'Igihe cyararenze' : ($daysLeft === 0 ? 'Birangira uyu munsi' : "Hasigaye iminsi $daysLeft") ?></span><?php endif; ?></dd>
      </dl>
    </div>
    <div class="panel">
      <h3>Uruhare rwanjye</h3>
      <?php if ($c['share_mode'] === 'free'): ?><p>Tanga uko ushoboye. Watanze <b><?= money($myPaid) ?></b>.</p>
      <?php else: ?><p>Ugomba gutanga <b><?= money($myShare) ?></b>, watanze <b><?= money($myPaid) ?></b>. <?= status_badge($myShare, $myPaid) ?></p><?php endif; ?>
      <?php if ($c['status'] === 'open'): ?><a class="btn btn-orchid" href="my_contributions.php#claim">Natanze, ohereza icyemezo</a><?php endif; ?>
    </div>
    <?php if ($fin): ?>
    <div class="panel">
      <h3>Ubuyobozi</h3>
      <a class="btn btn-primary w-100 mb-2" href="payments.php">Andika ubwishyu</a>
      <form method="post" class="d-flex gap-2 mb-2"><?= csrf_field() ?><input type="hidden" name="action" value="extend">
        <input class="form-control" type="date" name="end_date" value="<?= e($c['end_date']) ?>"><button class="btn btn-outline-secondary text-nowrap">Hindura itariki</button></form>
      <form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="toggle">
        <button class="btn btn-outline-<?= $c['status'] === 'open' ? 'danger' : 'success' ?> w-100"><?= $c['status'] === 'open' ? 'Funga igikorwa' : 'Ongera ufungure' ?></button></form>
      <div class="d-flex gap-2 mt-2">
        <a class="btn btn-outline-secondary flex-fill" href="export.php?type=campaign&id=<?= $id ?>&format=xlsx">Excel</a>
        <a class="btn btn-outline-secondary flex-fill" href="export.php?type=campaign&id=<?= $id ?>&format=pdf">PDF</a>
      </div>
    </div>
    <?php endif; ?>
  </div>
  <div class="col-lg-8">
    <?php if ($c['description']): ?><div class="panel"><div class="ann-body"><?= nl2p($c['description']) ?></div></div><?php endif; ?>
    <?php if ($fin): ?>
    <form method="post" class="panel">
      <?= csrf_field() ?><input type="hidden" name="action" value="shares">
      <div class="panel-head"><h3>Abaririmbyi (<?= $paidCount ?> barangije)</h3><input class="form-control" style="max-width:220px" placeholder="Shakisha..." data-filter="#cpt"></div>
      <div class="table-wrap">
      <table class="table" id="cpt">
        <thead><tr><th>Amazina</th><th class="num-cell">Agomba</th><th class="num-cell">Yatanze</th><th class="num-cell">Asigaye</th><th></th></tr></thead>
        <?php foreach ($people as $p): ?>
          <tr data-row><td><?= e($p['full_name']) ?></td>
            <td class="num-cell"><?php if ($c['share_mode'] === 'custom'): ?><input class="form-control form-control-sm text-end" style="width:110px;display:inline-block" type="number" min="0" step="100" name="share[<?= $p['id'] ?>]" value="<?= (int)$p['share'] ?>"><?php else: ?><?= $c['share_mode'] === 'free' ? '—' : money($p['share']) ?><?php endif; ?></td>
            <td class="num-cell"><?= money($p['paid']) ?></td>
            <td class="num-cell"><?= $c['share_mode'] === 'free' ? '—' : money(max(0, $p['share'] - $p['paid'])) ?></td>
            <td><?= $c['share_mode'] === 'free' ? ($p['paid'] ? '<span class="pill pill-paid">Yatanze</span>' : '') : status_badge((int)$p['share'], (int)$p['paid']) ?></td></tr>
        <?php endforeach; ?>
      </table>
      </div>
      <?php if ($c['share_mode'] === 'custom'): ?><div class="sticky-save"><span></span><button class="btn btn-primary">Bika uruhare rwa buri wese</button></div><?php endif; ?>
    </form>
    <?php endif; ?>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
