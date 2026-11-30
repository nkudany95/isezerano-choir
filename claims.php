<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_perm('finance');
$status = in_array(get('status'), ['pending', 'approved', 'rejected'], true) ? get('status') : 'pending';
$list = rows('SELECT c.*, u.full_name, k.title camp, (SELECT COUNT(*) FROM claim_messages m WHERE m.claim_id = c.id) msgs
    FROM claims c JOIN users u ON u.id = c.user_id LEFT JOIN campaigns k ON k.id = c.campaign_id
    WHERE c.status = ? ORDER BY c.created_at ' . ($status === 'pending' ? 'ASC' : 'DESC') . ' LIMIT 200', [$status]);
$counts = q('SELECT status, COUNT(*) FROM claims GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$title = 'Ibyemezo by\'ubwishyu';
require __DIR__ . '/includes/header.php';
?>
<ul class="nav nav-pills mb-3">
  <?php foreach (['pending' => 'Bitegereje', 'approved' => 'Byemejwe', 'rejected' => 'Byanzwe'] as $k => $l): ?>
    <li class="nav-item"><a class="nav-link <?= $status === $k ? 'active' : '' ?>" href="?status=<?= $k ?>"><?= $l ?> (<?= (int)($counts[$k] ?? 0) ?>)</a></li>
  <?php endforeach; ?>
</ul>
<div class="panel">
  <?php if (!$list): ?><div class="empty"><h2>Nta cyemezo gihari</h2><p>Iyo umuririmbyi yohereje icyemezo cy'ubwishyu, kigaragara hano.</p></div><?php else: ?>
  <div class="table-wrap">
  <table class="table">
    <thead><tr><th>Yoherejwe</th><th>Amazina</th><th>Ni iki</th><th class="num-cell">Amafaranga</th><th>Uburyo</th><th></th></tr></thead>
    <?php foreach ($list as $c): ?>
      <tr>
        <td class="text-nowrap"><?= ago($c['created_at']) ?></td>
        <td><?= e($c['full_name']) ?></td>
        <td><?= $c['campaign_id'] ? '<span class="pill pill-orchid">' . e($c['camp']) . '</span>' : e(period_label($c['period'])) ?></td>
        <td class="num-cell"><?= money($c['amount']) ?></td>
        <td><?= e($c['method']) ?><?= $c['proof_file'] ? ' <i class="bi bi-paperclip" title="Hari icyemezo"></i>' : '' ?></td>
        <td class="text-end"><a class="btn btn-sm btn-primary" href="claim.php?id=<?= $c['id'] ?>">Fungura (<?= (int)$c['msgs'] ?>)</a></td>
      </tr>
    <?php endforeach; ?>
  </table>
  </div>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/includes/footer.php';
