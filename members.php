<?php
require __DIR__ . '/includes/bootstrap.php';
$u = require_login();
$seePhones = can('members_manage') || can('reports');
$showInactive = get('all') === '1' && $seePhones;
$list = rows('SELECT * FROM users ' . ($showInactive ? '' : "WHERE status = 'active' ") . 'ORDER BY full_name');
$byVoice = array_count_values(array_filter(array_column($list, 'voice')));
$title = 'Abaririmbyi';
require __DIR__ . '/includes/header.php';
?>
<div class="stats">
  <div class="stat"><div class="lbl">Abaririmbyi bose</div><div class="num"><?= count($list) ?></div></div>
  <?php foreach (VOICES as $v): ?><div class="stat orchid"><div class="lbl"><?= $v ?></div><div class="num"><?= $byVoice[$v] ?? 0 ?></div></div><?php endforeach; ?>
</div>
<div class="panel">
  <div class="panel-head">
    <input class="form-control" style="max-width:320px" placeholder="Shakisha izina..." data-filter="#mt">
    <div class="d-flex gap-2">
      <?php if ($seePhones): ?><a class="btn btn-outline-secondary" href="?all=<?= $showInactive ? '0' : '1' ?>"><?= $showInactive ? 'Abakora gusa' : 'Erekana n\'abatagikora' ?></a><?php endif; ?>
      <?php if (can('members_manage')): ?><a class="btn btn-primary" href="member_edit.php"><i class="bi bi-person-plus"></i> Ongeraho umuririmbyi</a><?php endif; ?>
    </div>
  </div>
  <div class="table-wrap">
  <table class="table" id="mt">
    <thead><tr><th>No</th><th>Amazina</th><th>Ijwi</th><?php if ($seePhones): ?><th>Telefoni</th><th>Inshingano</th><th class="num-cell">Umusanzu</th><th></th><?php endif; ?></tr></thead>
    <tbody>
    <?php foreach ($list as $m): ?>
      <tr data-row>
        <td class="muted"><?= e($m['member_no']) ?></td>
        <td><?= e($m['full_name']) ?><?= $m['status'] === 'inactive' ? ' <span class="pill pill-muted">Ntagikora</span>' : '' ?></td>
        <td><?= e($m['voice'] ?: '—') ?></td>
        <?php if ($seePhones): ?>
          <td><?= e($m['phone'] ?: '—') ?></td>
          <td><?= $m['role'] !== 'member' ? '<span class="pill pill-info">' . e(ROLE_LABELS[$m['role']]) . '</span>' : '' ?></td>
          <td class="num-cell"><?= money($m['monthly_amount']) ?></td>
          <td class="text-end"><a href="member.php?id=<?= $m['id'] ?>">Reba</a></td>
        <?php endif; ?>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  </div>
</div>
<?php require __DIR__ . '/includes/footer.php';
